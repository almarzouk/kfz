<?php

use App\Domain\Automation\Schedules\ServiceType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceRecord;
use App\Models\TireStorage;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderTask;
use Illuminate\Support\Carbon;

function createTireHotelActor(Company $company): User
{
    assignPlan($company, 'professional');
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    return $user;
}

test('full einlagern to auslagern cycle creates tire change service record', function () {
    $company = Company::factory()->create();
    $user = createTireHotelActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create());
    $vehicle = withTenant($company, fn () => Vehicle::factory()->create(['customer_id' => $customer->id]));
    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
    ]));

    $stored = $this->actingAs($user)
        ->postJson('/api/v1/tire-storages', [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'season' => 'winter',
            'wheels' => [
                ['position' => 'VL', 'tread_mm' => 5.0],
                ['position' => 'VR', 'tread_mm' => 5.0],
            ],
            'location_code' => 'R-A1',
            'work_order_id' => $workOrder->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'eingelagert');

    $storageId = $stored->json('data.id');
    $token = $stored->json('data.label_token');

    $this->actingAs($user)
        ->postJson("/api/v1/tire-storages/{$storageId}/retrieve", [
            'work_order_id' => $workOrder->id,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'ausgelagert');

    $record = withTenant($company, fn () => ServiceRecord::query()
        ->where('vehicle_id', $vehicle->id)
        ->where('service_type', ServiceType::TireChange->value)
        ->first());

    expect($record)->not->toBeNull()
        ->and($record->details['tire_storage_id'] ?? null)->toBe($storageId);

    $this->actingAs($user)
        ->getJson("/api/v1/tire-storages/by-token/{$token}")
        ->assertOk()
        ->assertJsonPath('data.id', $storageId);
});

test('storage label token resolves after six months', function () {
    Carbon::setTestNow('2026-01-15 10:00:00');

    $company = Company::factory()->create();
    $user = createTireHotelActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create());
    $vehicle = withTenant($company, fn () => Vehicle::factory()->create(['customer_id' => $customer->id]));

    $stored = $this->actingAs($user)
        ->postJson('/api/v1/tire-storages', [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'season' => 'sommer',
            'wheels' => [['position' => 'VL', 'tread_mm' => 6.0]],
            'location_code' => 'R-B2',
        ])
        ->assertCreated();

    $token = $stored->json('data.label_token');

    Carbon::setTestNow('2026-07-15 10:00:00');

    $this->actingAs($user)
        ->getJson("/api/v1/tire-storages/by-token/{$token}")
        ->assertOk()
        ->assertJsonPath('data.label_token', $token);

    Carbon::setTestNow();
});

test('low tread at einlagern creates upsell task on linked work order', function () {
    $company = Company::factory()->create();
    $user = createTireHotelActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create());
    $vehicle = withTenant($company, fn () => Vehicle::factory()->create(['customer_id' => $customer->id]));
    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
    ]));

    $this->actingAs($user)
        ->postJson('/api/v1/tire-storages', [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'season' => 'winter',
            'wheels' => [
                ['position' => 'VL', 'tread_mm' => 2.5],
                ['position' => 'VR', 'tread_mm' => 5.0],
            ],
            'work_order_id' => $workOrder->id,
        ])
        ->assertCreated();

    $task = withTenant($company, fn () => WorkOrderTask::query()
        ->where('work_order_id', $workOrder->id)
        ->where('title', 'Neue Reifen anbieten (Profiltiefe < 3 mm)')
        ->first());

    expect($task)->not->toBeNull()
        ->and($task->source)->toBe(WorkOrderTask::SOURCE_MANUAL);
});

test('capacity view counts stored sets by location', function () {
    $company = Company::factory()->create();
    $user = createTireHotelActor($company);

    withTenant($company, fn () => TireStorage::factory()->create(['location_code' => 'R-A1']));
    withTenant($company, fn () => TireStorage::factory()->create(['location_code' => 'R-A1']));
    withTenant($company, fn () => TireStorage::factory()->create([
        'location_code' => 'R-B1',
        'retrieved_at' => now()->toDateString(),
    ]));

    $response = $this->actingAs($user)
        ->getJson('/api/v1/tire-storages/capacity')
        ->assertOk();

    $rows = collect($response->json('data'));
    expect($rows->firstWhere('location_code', 'R-A1')['count'] ?? null)->toBe(2)
        ->and($rows->firstWhere('location_code', 'R-B1'))->toBeNull();
});
