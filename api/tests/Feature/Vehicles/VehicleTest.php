<?php

use App\Domain\Vehicles\Support\MileageMonotonicityChecker;
use App\Domain\Vehicles\Support\VinValidator;
use App\Models\Company;
use App\Models\Customer;
use App\Models\KbaType;
use App\Models\MileageLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleOwnershipTransfer;
use App\Models\WorkOrder;

function createVehicleActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

test('kba lookup returns manufacturer brand from hsn alone', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);

    $this->actingAs($user)
        ->getJson('/api/v1/kba-types/lookup?hsn=0603')
        ->assertOk()
        ->assertJsonPath('meta.found', true)
        ->assertJsonPath('data.brand', 'Volkswagen')
        ->assertJsonPath('data.model', null);
});

test('kba lookup prefers seeded type over manufacturer brand', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);

    KbaType::query()->create([
        'hsn' => '0603',
        'tsn' => 'BJM',
        'brand' => 'Volkswagen',
        'model' => 'Golf VII',
        'variant' => '1.6 TDI',
        'fuel_type' => 'diesel',
        'power_kw' => 81,
        'engine_code' => 'CXXB',
    ]);

    $this->actingAs($user)
        ->getJson('/api/v1/kba-types/lookup?hsn=0603&tsn=BJM')
        ->assertOk()
        ->assertJsonPath('meta.found', true)
        ->assertJsonPath('data.brand', 'Volkswagen')
        ->assertJsonPath('data.model', 'Golf VII');
});

test('kba lookup returns not found for unknown hsn', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);

    $this->actingAs($user)
        ->getJson('/api/v1/kba-types/lookup?hsn=9999')
        ->assertOk()
        ->assertJsonPath('meta.found', false)
        ->assertJsonPath('data', null);
});

test('creating vehicle with hsn only autofills manufacturer brand', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    $this->actingAs($user)
        ->postJson('/api/v1/vehicles', [
            'customer_id' => $customer->id,
            'plate' => 'EL-KA 601',
            'hsn' => '1344',
        ])
        ->assertCreated()
        ->assertJsonPath('data.brand', 'Opel')
        ->assertJsonPath('data.model', null);
});

test('creating vehicle with hsn tsn autofills brand and model', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    KbaType::query()->create([
        'hsn' => '0603',
        'tsn' => 'BJM',
        'brand' => 'Volkswagen',
        'model' => 'Golf VII',
        'variant' => '1.6 TDI',
        'fuel_type' => 'diesel',
        'power_kw' => 81,
        'engine_code' => 'CXXB',
    ]);

    $this->actingAs($user)
        ->postJson('/api/v1/vehicles', [
            'customer_id' => $customer->id,
            'plate' => 'EL-KA 123',
            'hsn' => '0603',
            'tsn' => 'BJM',
        ])
        ->assertCreated()
        ->assertJsonPath('data.brand', 'Volkswagen')
        ->assertJsonPath('data.model', 'Golf VII')
        ->assertJsonPath('data.plate', 'EL-KA 123');
});

test('duplicate active plate returns warning without blocking create', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'plate' => 'B-AB 100',
        'status' => 'active',
    ]);

    $this->actingAs($user)
        ->postJson('/api/v1/vehicles', [
            'customer_id' => $customer->id,
            'plate' => 'B AB 100',
        ])
        ->assertCreated()
        ->assertJsonCount(1, 'meta.duplicate_warnings');
});

test('vehicle transfer preserves ownership history stamps', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);
    $fromCustomer = Customer::factory()->create(['company_id' => $company->id]);
    $toCustomer = Customer::factory()->create(['company_id' => $company->id]);

    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $fromCustomer->id,
        'plate' => 'EL-KA 200',
    ]);

    $workOrder = WorkOrder::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $fromCustomer->id,
        'vehicle_id' => $vehicle->id,
        'number' => 'A-2026-00001',
    ]);

    $this->actingAs($user)
        ->postJson("/api/v1/vehicles/{$vehicle->id}/transfer", [
            'to_customer_id' => $toCustomer->id,
            'notes' => 'Verkauf',
        ])
        ->assertOk()
        ->assertJsonPath('data.customer_id', $toCustomer->id);

    $transfer = VehicleOwnershipTransfer::query()->first();
    expect($transfer)->not->toBeNull()
        ->and($transfer->from_customer_id)->toBe($fromCustomer->id)
        ->and($transfer->to_customer_id)->toBe($toCustomer->id);

    $workOrder->refresh();
    expect($workOrder->customer_id)->toBe($fromCustomer->id);
});

test('mileage log warns on lower km but still records entry', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $this->actingAs($user)
        ->postJson("/api/v1/vehicles/{$vehicle->id}/mileage", ['km' => 120000])
        ->assertCreated()
        ->assertJsonPath('meta.warning', null);

    $this->actingAs($user)
        ->postJson("/api/v1/vehicles/{$vehicle->id}/mileage", ['km' => 119500])
        ->assertCreated()
        ->assertJsonPath('data.km', 119500)
        ->assertJsonPath('meta.warning', 'Kilometerstand (119500 km) liegt unter dem letzten Eintrag (120000 km).');

    expect(MileageLog::query()->where('vehicle_id', $vehicle->id)->count())->toBe(2);
});

test('invalid vin is rejected on create', function () {
    $company = Company::factory()->create();
    $user = createVehicleActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    $this->actingAs($user)
        ->postJson('/api/v1/vehicles', [
            'customer_id' => $customer->id,
            'plate' => 'EL-KA 999',
            'vin' => 'INVALIDVIN1234567',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['vin']);
});

test('vin validator accepts known valid vin', function () {
    expect(app(VinValidator::class)->isValid('1HGCM82633A004352'))->toBeTrue();
});

test('mileage monotonicity checker returns warning for decreasing km', function () {
    $company = Company::factory()->create();
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    withTenant($company, function () use ($vehicle): void {
        MileageLog::query()->create([
            'vehicle_id' => $vehicle->id,
            'km' => 50000,
            'recorded_at' => now()->subDay(),
            'source' => MileageLog::SOURCE_MANUAL,
        ]);
    });

    $check = app(MileageMonotonicityChecker::class)->check($vehicle->id, 49000);

    expect($check['warning'])->toContain('49000')
        ->and($check['previous_km'])->toBe(50000);
});
