<?php

use App\Domain\Inspections\Events\InspectionCompleted;
use App\Domain\Inspections\Pdf\RenderAnnahmeProtocol;
use App\Domain\Vehicles\Events\MileageLogged;
use App\Mail\InspectionProtocolMail;
use App\Models\Company;
use App\Models\Customer;
use App\Models\InspectionReport;
use App\Models\MileageLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

function createInspectionActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

function fakeGotenbergPdf(): void
{
    Http::fake([
        '*forms/chromium/convert/html' => Http::response(
            "%PDF-1.4\n% Fake PDF for tests\n%%EOF",
            200,
            ['Content-Type' => 'application/pdf'],
        ),
    ]);
}

test('inspection report draft can be created and patched', function () {
    $company = Company::factory()->create();
    $user = createInspectionActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'kunde@example.test',
    ]));

    $vehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'plate' => 'EM-A 1234',
    ]));

    $createResponse = $this->actingAs($user)
        ->postJson('/api/v1/inspection-reports', [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'mileage_km' => 84_500,
            'fuel_level' => 55,
            'wishes' => 'HU/AU',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.mileage_km', 84500);

    $reportId = $createResponse->json('data.id');

    $this->actingAs($user)
        ->patchJson("/api/v1/inspection-reports/{$reportId}", [
            'damages' => [[
                'x' => 42,
                'y' => 18,
                'view' => 'front',
                'type' => 'Kratzer',
                'severity' => 'minor',
            ]],
            'checklist' => ['tread_fl' => 3.8],
        ])
        ->assertOk()
        ->assertJsonPath('data.damages.0.x', 42)
        ->assertJsonPath('data.damages.0.type', 'Kratzer');
});

test('completing inspection writes mileage log and creates work order', function () {
    Event::fake([InspectionCompleted::class, MileageLogged::class]);
    Mail::fake();
    fakeGotenbergPdf();

    $company = Company::factory()->create();
    $user = createInspectionActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'annahme@example.test',
    ]));

    $vehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]));

    $report = withTenant($company, fn () => InspectionReport::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'performed_by' => $user->id,
        'mileage_km' => 92_300,
        'fuel_level' => 40,
        'wishes' => 'Bremsen prüfen',
        'damages' => [[
            'x' => 61.5,
            'y' => 33.2,
            'view' => 'left',
            'type' => 'Delle',
            'severity' => 'moderate',
            'media_id' => null,
        ]],
    ]));

    $response = $this->actingAs($user)
        ->postJson("/api/v1/inspection-reports/{$report->id}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.pdf_document_id', fn ($value) => filled($value));

    $workOrder = WorkOrder::query()->find($response->json('data.work_order_id'));

    expect($workOrder)->not->toBeNull()
        ->and($workOrder->status)->toBe('fahrzeug_angenommen')
        ->and($workOrder->source)->toBe('walk_in');

    $mileage = MileageLog::query()
        ->where('vehicle_id', $vehicle->id)
        ->where('source', MileageLog::SOURCE_RECEPTION)
        ->latest('recorded_at')
        ->first();

    expect($mileage)->not->toBeNull()
        ->and($mileage->km)->toBe(92300);

    Event::assertDispatched(InspectionCompleted::class);
    Event::assertDispatched(MileageLogged::class);

    Mail::assertSent(InspectionProtocolMail::class, function (InspectionProtocolMail $mail): bool {
        return count($mail->attachments()) === 1;
    });
});

test('pdf template renders damage markers at normalized coordinates', function () {
    $company = Company::factory()->create();
    $user = createInspectionActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
    ]));

    $vehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]));

    $report = withTenant($company, fn () => InspectionReport::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'performed_by' => $user->id,
        'mileage_km' => 50_000,
        'damages' => [[
            'x' => 42,
            'y' => 18,
            'view' => 'front',
            'type' => 'Steinschlag',
            'severity' => 'major',
            'media_id' => null,
        ]],
    ]));

    $html = app(RenderAnnahmeProtocol::class)->renderHtml($report);

    expect($html)
        ->toContain('data-x="42"')
        ->toContain('data-y="18"')
        ->toContain('left: 42%')
        ->toContain('top: 18%')
        ->toContain('Steinschlag');
});

test('completed inspection report cannot be patched', function () {
    $company = Company::factory()->create();
    $user = createInspectionActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
    ]));

    $vehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]));

    $report = withTenant($company, fn () => InspectionReport::factory()->completed()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'performed_by' => $user->id,
    ]));

    $this->actingAs($user)
        ->patchJson("/api/v1/inspection-reports/{$report->id}", [
            'wishes' => 'Neuer Wunsch',
        ])
        ->assertStatus(409);
});

test('completing inspection stores pdf document on vehicle', function () {
    Mail::fake();
    fakeGotenbergPdf();

    $company = Company::factory()->create();
    $user = createInspectionActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'pdf@example.test',
    ]));

    $vehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]));

    $report = withTenant($company, fn () => InspectionReport::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'performed_by' => $user->id,
        'mileage_km' => 12_000,
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/inspection-reports/{$report->id}/complete")
        ->assertOk();

    $document = VehicleDocument::query()
        ->where('vehicle_id', $vehicle->id)
        ->where('category', VehicleDocument::CATEGORY_ANNAHMEPROTOKOLL)
        ->first();

    expect($document)->not->toBeNull()
        ->and($document->mime_type)->toBe('application/pdf');
});
