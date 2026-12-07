<?php

use App\Domain\Scheduling\Events\AppointmentBooked;
use App\Domain\Scheduling\Events\AppointmentMissed;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkshopResource;
use Illuminate\Support\Facades\Event;

function createSchedulingActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

test('workshop resources can be listed and created', function () {
    $company = Company::factory()->create();
    $user = createSchedulingActor($company);

    $this->actingAs($user)
        ->postJson('/api/v1/resources', [
            'name' => 'Hebebühne 1',
            'kind' => 'lift',
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Hebebühne 1');

    $this->actingAs($user)
        ->getJson('/api/v1/resources')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('appointments reject overlapping bookings on the same resource with 409', function () {
    Event::fake([AppointmentBooked::class]);

    $company = Company::factory()->create();
    $user = createSchedulingActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $resource = withTenant($company, fn () => WorkshopResource::factory()->create([
        'company_id' => $company->id,
        'name' => 'Hebebühne 1',
    ]));

    $startsAt = now()->addDay()->setTime(10, 0)->toIso8601String();
    $endsAt = now()->addDay()->setTime(11, 0)->toIso8601String();

    $this->actingAs($user)
        ->postJson('/api/v1/appointments', [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'title' => 'Inspektion',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'resource_id' => $resource->id,
        ])
        ->assertCreated();

    $this->actingAs($user)
        ->postJson('/api/v1/appointments', [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'title' => 'HU/AU',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'resource_id' => $resource->id,
        ])
        ->assertStatus(409);

    Event::assertDispatched(AppointmentBooked::class);
});

test('calendar index returns appointments in requested range', function () {
    $company = Company::factory()->create();
    $user = createSchedulingActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $resource = withTenant($company, fn () => WorkshopResource::factory()->create([
        'company_id' => $company->id,
    ]));

    $startsAt = now()->addDays(2)->setTime(9, 0);
    $endsAt = $startsAt->copy()->addHour();

    withTenant($company, fn () => Appointment::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'resource_id' => $resource->id,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'title' => 'Ölwechsel',
    ]));

    $from = now()->addDay()->toDateString();
    $to = now()->addDays(7)->toDateString();

    $this->actingAs($user)
        ->getJson("/api/v1/appointments?from={$from}&to={$to}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Ölwechsel')
        ->assertJsonPath('data.0.resource_id', $resource->id);
});

test('marking no-show emits AppointmentMissed event', function () {
    Event::fake([AppointmentMissed::class]);

    $company = Company::factory()->create();
    $user = createSchedulingActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $resource = withTenant($company, fn () => WorkshopResource::factory()->create([
        'company_id' => $company->id,
    ]));

    $appointment = withTenant($company, fn () => Appointment::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'resource_id' => $resource->id,
        'status' => 'bestaetigt',
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/appointments/{$appointment->id}/mark-no-show")
        ->assertOk()
        ->assertJsonPath('data.status', 'no_show');

    Event::assertDispatched(AppointmentMissed::class);
});

test('appointment can be linked to a work order and moves order to termin_geplant', function () {
    $company = Company::factory()->create();
    $user = createSchedulingActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $resource = withTenant($company, fn () => WorkshopResource::factory()->create([
        'company_id' => $company->id,
    ]));

    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'number' => 'A-2026-01001',
        'status' => 'anfrage',
    ]));

    $appointment = withTenant($company, fn () => Appointment::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'resource_id' => $resource->id,
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/appointments/{$appointment->id}/link-work-order", [
            'work_order_id' => $workOrder->id,
        ])
        ->assertOk()
        ->assertJsonPath('data.work_order_id', $workOrder->id);

    expect($workOrder->refresh()->status)->toBe('termin_geplant');
});

test('daily missed job marks past appointments and emits event', function () {
    Event::fake([AppointmentMissed::class]);

    $company = Company::factory()->create();
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $resource = withTenant($company, fn () => WorkshopResource::factory()->create([
        'company_id' => $company->id,
    ]));

    withTenant($company, fn () => Appointment::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
        'resource_id' => $resource->id,
        'status' => 'geplant',
        'starts_at' => now()->subDays(2)->setTime(10, 0),
        'ends_at' => now()->subDays(2)->setTime(11, 0),
    ]));

    $this->artisan('appointments:mark-missed')->assertSuccessful();

    expect(Appointment::withoutCompanyScope()->where('status', 'no_show')->count())->toBe(1);
    Event::assertDispatched(AppointmentMissed::class);
});
