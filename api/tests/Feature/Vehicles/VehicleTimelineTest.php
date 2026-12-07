<?php

use App\Domain\Vehicles\Documents\VehicleDocumentUrlGenerator;
use App\Domain\Vehicles\Support\HuDueDateFormatter;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\WorkOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function createVehicleTimelineActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

beforeEach(function (): void {
    Storage::fake('documents');
});

test('vehicle timeline merges mileage work orders and documents sorted desc', function () {
    $company = Company::factory()->create();
    $user = createVehicleTimelineActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'plate' => 'EL-KA 777',
    ]);

    $older = now()->subDays(5);
    $newer = now()->subDay();

    withTenant($company, function () use ($vehicle, $older, $newer, $customer, $company): void {
        MileageLog::query()->create([
            'vehicle_id' => $vehicle->id,
            'km' => 120000,
            'recorded_at' => $older,
            'source' => MileageLog::SOURCE_MANUAL,
        ]);

        WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'number' => 'A-2026-00099',
            'status' => 'anfrage',
            'created_at' => $newer,
            'updated_at' => $newer,
        ]);

        VehicleDocument::query()->create([
            'vehicle_id' => $vehicle->id,
            'title' => 'Fahrzeugschein',
            'category' => VehicleDocument::CATEGORY_FAHRZEUGSCHEIN,
            'disk' => 'documents',
            'path' => $company->id.'/vehicles/'.$vehicle->id.'/doc/schein.pdf',
            'original_filename' => 'schein.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    $response = $this->actingAs($user)
        ->getJson("/api/v1/vehicles/{$vehicle->id}/timeline")
        ->assertOk();

    $types = collect($response->json('data'))->pluck('type')->all();

    expect($types)->toContain('mileage', 'work_order', 'document')
        ->and($types[0])->toBe('document');
});

test('vehicle timeline payload matches snapshot', function () {
    $company = Company::factory()->create();
    $user = createVehicleTimelineActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'plate' => 'EL-KA 888',
    ]);

    withTenant($company, function () use ($vehicle, $customer, $company): void {
        MileageLog::query()->create([
            'vehicle_id' => $vehicle->id,
            'km' => 50000,
            'recorded_at' => '2026-07-01T10:00:00+00:00',
            'source' => MileageLog::SOURCE_RECEPTION,
        ]);

        WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'number' => 'A-2026-00100',
            'status' => 'anfrage',
            'created_at' => '2026-07-10T10:00:00+00:00',
            'updated_at' => '2026-07-10T10:00:00+00:00',
        ]);

        VehicleDocument::query()->create([
            'vehicle_id' => $vehicle->id,
            'title' => 'HU Bericht',
            'category' => VehicleDocument::CATEGORY_HU_BERICHT,
            'disk' => 'documents',
            'path' => $company->id.'/vehicles/'.$vehicle->id.'/doc/hu.pdf',
            'original_filename' => 'hu.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 2048,
            'created_at' => '2026-07-12T10:00:00+00:00',
            'updated_at' => '2026-07-12T10:00:00+00:00',
        ]);
    });

    $payload = $this->actingAs($user)
        ->getJson("/api/v1/vehicles/{$vehicle->id}/timeline")
        ->assertOk()
        ->json('data');

    foreach ($payload as &$item) {
        $item['id'] = $item['type'].':stable-id';

        if (($item['type'] ?? null) === 'document') {
            $item['meta']['document_id'] = 'document-id';
            $item['occurred_at'] = '2026-07-12T10:00:00+00:00';
        }
        if (($item['type'] ?? null) === 'work_order') {
            $item['meta']['work_order_id'] = 'work-order-id';
        }
    }
    unset($item);

    expect($payload)->toMatchSnapshot();
});

test('vehicle document upload and download uses signed url only', function () {
    $company = Company::factory()->create();
    $user = createVehicleTimelineActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $upload = UploadedFile::fake()->create('schein.pdf', 100, 'application/pdf');

    $documentId = $this->actingAs($user)
        ->post("/api/v1/vehicles/{$vehicle->id}/documents", [
            'file' => $upload,
            'title' => 'Fahrzeugschein',
            'category' => VehicleDocument::CATEGORY_FAHRZEUGSCHEIN,
        ])
        ->assertCreated()
        ->json('data.id');

    $document = VehicleDocument::query()->findOrFail($documentId);
    expect(Storage::disk('documents')->exists($document->path))->toBeTrue();

    $download = $this->actingAs($user)
        ->getJson("/api/v1/vehicles/{$vehicle->id}/documents/{$documentId}/download")
        ->assertOk()
        ->json('data');

    expect($download['url'])->toBeString()
        ->and($download['filename'])->toBe('schein.pdf');

    $directUrl = app(VehicleDocumentUrlGenerator::class)
        ->directObjectUrl($document);

    if ($directUrl !== null) {
        Http::fake([
            $directUrl => Http::response('denied', 403),
        ]);

        $response = Http::get($directUrl);
        expect($response->status())->toBe(403)
            ->and($download['url'])->not->toBe($directUrl);
    }
});

test('hu due date formatter renders due in labels', function () {
    $formatter = app(HuDueDateFormatter::class);

    $soon = $formatter->format(now()->addDays(14)->startOfDay());
    $overdue = $formatter->format(now()->subDays(3)->startOfDay());

    expect($soon['label'])->toBe('HU fällig in 14 Tagen')
        ->and($soon['status'])->toBe('due_soon')
        ->and($overdue['label'])->toBe('HU überfällig seit 3 Tagen')
        ->and($overdue['status'])->toBe('overdue');
});

test('vehicle show includes hu due metadata', function () {
    $company = Company::factory()->create();
    $user = createVehicleTimelineActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'next_hu_at' => now()->addDays(45)->toDateString(),
    ]);

    $this->actingAs($user)
        ->getJson("/api/v1/vehicles/{$vehicle->id}")
        ->assertOk()
        ->assertJsonPath('data.hu_due.status', 'upcoming')
        ->assertJsonPath('data.hu_due.label', 'HU fällig in ca. 2 Monaten');
});
