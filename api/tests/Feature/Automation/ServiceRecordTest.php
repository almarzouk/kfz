<?php

use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Schedules\RecomputeServiceSchedules;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\WorkOrders\Events\WorkOrderCompleted;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\ServiceRecord;
use App\Models\ServiceSchedule;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;

function createServiceActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

function createWorkOrderReadyForCompletion(Company $company, array $itemTitles = ['Ölwechsel']): WorkOrder
{
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    return withTenant($company, function () use ($company, $customer, $vehicle, $itemTitles): WorkOrder {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => 'fertig_zur_abholung',
        ]);

        foreach (array_values($itemTitles) as $index => $title) {
            WorkOrderItem::factory()->create([
                'company_id' => $company->id,
                'work_order_id' => $workOrder->id,
                'position' => $index + 1,
                'type' => WorkOrderItem::TYPE_LABOR,
                'title' => $title,
            ]);
        }

        return $workOrder->fresh(['items', 'vehicle', 'customer']);
    });
}

test('oil change recorded on 15.07.2026 schedules next due on 15.07.2027', function () {
    Carbon::setTestNow('2026-07-15 10:00:00');

    $company = Company::factory()->create();
    $workOrder = createWorkOrderReadyForCompletion($company);
    $user = createServiceActor($company);

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/complete", [
            'service_types' => [ServiceType::OilChange->value],
            'performed_at' => '2026-07-15',
            'mileage_km' => 80_000,
        ])
        ->assertOk();

    $schedule = ServiceSchedule::query()
        ->where('vehicle_id', $workOrder->vehicle_id)
        ->where('service_type', ServiceType::OilChange->value)
        ->first();

    expect($schedule)->not->toBeNull()
        ->and($schedule->last_done_at?->toDateString())->toBe('2026-07-15')
        ->and($schedule->next_due_at?->toDateString())->toBe('2027-07-15');

    Carbon::setTestNow();
});

test('km forecast picks earlier due date when km-based interval is sooner', function () {
    Carbon::setTestNow('2026-07-15 10:00:00');

    $company = Company::factory()->create();
    $workOrder = createWorkOrderReadyForCompletion($company);
    $user = createServiceActor($company);

    withTenant($company, function () use ($workOrder): void {
        MileageLog::query()->create([
            'vehicle_id' => $workOrder->vehicle_id,
            'km' => 70_000,
            'recorded_at' => now()->subDays(30),
            'source' => MileageLog::SOURCE_MANUAL,
        ]);

        MileageLog::query()->create([
            'vehicle_id' => $workOrder->vehicle_id,
            'km' => 73_000,
            'recorded_at' => now(),
            'source' => MileageLog::SOURCE_MANUAL,
        ]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/complete", [
            'service_types' => [ServiceType::OilChange->value],
            'performed_at' => '2026-07-15',
            'mileage_km' => 73_000,
        ])
        ->assertOk();

    $schedule = ServiceSchedule::query()
        ->where('vehicle_id', $workOrder->vehicle_id)
        ->where('service_type', ServiceType::OilChange->value)
        ->first();

    expect($schedule)->not->toBeNull()
        ->and($schedule->next_due_at?->toDateString())->toBe('2026-12-12')
        ->and($schedule->next_due_at?->lessThan(Carbon::parse('2027-07-15')))->toBeTrue();

    Carbon::setTestNow();
});

test('completion preview nudges when no service types are detected', function () {
    $company = Company::factory()->create();
    $workOrder = createWorkOrderReadyForCompletion($company, ['Allgemeine Diagnose']);
    $user = createServiceActor($company);

    $this->actingAs($user)
        ->getJson("/api/v1/work-orders/{$workOrder->id}/completion-preview")
        ->assertOk()
        ->assertJsonPath('data.nudge_no_services', true)
        ->assertJsonPath('data.detected_service_types', []);
});

test('work order completion writes service records and emits events', function () {
    Event::fake([ServiceRecorded::class, WorkOrderCompleted::class]);

    $company = Company::factory()->create();
    $workOrder = createWorkOrderReadyForCompletion($company);
    $user = createServiceActor($company);

    $this->actingAs($user)
        ->getJson("/api/v1/work-orders/{$workOrder->id}/completion-preview")
        ->assertOk()
        ->assertJsonPath('data.detected_service_types.0.service_type', ServiceType::OilChange->value);

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/complete", [
            'service_types' => [ServiceType::OilChange->value],
            'performed_at' => now()->toDateString(),
            'mileage_km' => 50_000,
        ])
        ->assertOk()
        ->assertJsonPath('data.work_order.status', 'abgeschlossen');

    expect(ServiceRecord::query()->where('work_order_id', $workOrder->id)->count())->toBe(1);

    Event::assertDispatched(ServiceRecorded::class, 1);
    Event::assertDispatched(WorkOrderCompleted::class, 1);
});

test('schedules recompute job refreshes all vehicle schedules', function () {
    Carbon::setTestNow('2026-07-15 10:00:00');

    $company = Company::factory()->create();
    $workOrder = createWorkOrderReadyForCompletion($company);

    withTenant($company, function () use ($workOrder): void {
        ServiceRecord::query()->create([
            'vehicle_id' => $workOrder->vehicle_id,
            'customer_id' => $workOrder->customer_id,
            'service_type' => ServiceType::OilChange->value,
            'performed_at' => '2026-07-15',
            'mileage_km' => 80_000,
            'source' => ServiceRecord::SOURCE_MANUAL,
        ]);
    });

    expect(app(RecomputeServiceSchedules::class)->execute())->toBe(1);

    $schedule = ServiceSchedule::query()
        ->where('vehicle_id', $workOrder->vehicle_id)
        ->where('service_type', ServiceType::OilChange->value)
        ->first();

    expect($schedule?->next_due_at?->toDateString())->toBe('2027-07-15');

    Carbon::setTestNow();
});

test('tenant service item mappings are used for detection', function () {
    $company = Company::factory()->create([
        'settings' => array_merge(
            is_array(Company::factory()->make()->settings) ? Company::factory()->make()->settings : [],
            [
                'service_item_mappings' => [
                    ['pattern' => 'Spezialservice XYZ', 'service_type' => ServiceType::Inspection->value],
                ],
            ],
        ),
    ]);

    $workOrder = createWorkOrderReadyForCompletion($company, ['Spezialservice XYZ']);
    $user = createServiceActor($company);

    $this->actingAs($user)
        ->getJson("/api/v1/work-orders/{$workOrder->id}/completion-preview")
        ->assertOk()
        ->assertJsonPath('data.detected_service_types.0.service_type', ServiceType::Inspection->value)
        ->assertJsonPath('data.detected_service_types.0.source', 'tenant_mapping');
});

test('vehicle service schedules endpoint returns due entries', function () {
    Carbon::setTestNow('2026-07-15 10:00:00');

    $company = Company::factory()->create();
    $workOrder = createWorkOrderReadyForCompletion($company);
    $user = createServiceActor($company);

    withTenant($company, function () use ($workOrder): void {
        ServiceSchedule::query()->create([
            'vehicle_id' => $workOrder->vehicle_id,
            'service_type' => ServiceType::OilChange->value,
            'last_done_at' => '2026-07-15',
            'interval_months' => 12,
            'interval_km' => 15_000,
            'next_due_at' => '2027-07-15',
            'source' => ServiceSchedule::SOURCE_DEFAULT,
        ]);
    });

    $this->actingAs($user)
        ->getJson("/api/v1/vehicles/{$workOrder->vehicle_id}/service-schedules")
        ->assertOk()
        ->assertJsonPath('data.0.service_type', ServiceType::OilChange->value)
        ->assertJsonPath('data.0.next_due_at', '2027-07-15')
        ->assertJsonPath('data.0.due.status', 'ok');

    Carbon::setTestNow();
});
