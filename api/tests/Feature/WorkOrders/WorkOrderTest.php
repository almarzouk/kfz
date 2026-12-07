<?php

use App\Domain\WorkOrders\Events\WorkOrderCreated;
use App\Domain\WorkOrders\Events\WorkOrderStatusChanged;
use App\Models\Company;
use App\Models\Customer;
use App\Models\TenantCounter;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusEvent;
use App\Support\Sequences\WorkOrderNumberAllocator;
use Illuminate\Support\Facades\Event;

function createWorkOrderActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

test('work order can be created with gapless number and initial status event', function () {
    Event::fake([WorkOrderCreated::class]);

    $company = Company::factory()->create();
    $user = createWorkOrderActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/v1/work-orders', [
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'customer_wishes' => 'Bitte vor Abholung anrufen.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'anfrage')
        ->assertJsonPath('data.status_label', 'Anfrage');

    $number = $response->json('data.number');
    expect($number)->toMatch('/^A-\d{4}-\d{5}$/');

    $workOrderId = $response->json('data.id');

    expect(WorkOrderStatusEvent::query()->where('work_order_id', $workOrderId)->count())->toBe(1)
        ->and(WorkOrderStatusEvent::query()->where('work_order_id', $workOrderId)->value('to_status'))->toBe('anfrage');

    Event::assertDispatched(WorkOrderCreated::class);
});

test('work order status transition writes event and rejects illegal jump with 409', function () {
    Event::fake([WorkOrderStatusChanged::class]);

    $company = Company::factory()->create();
    $user = createWorkOrderActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $workOrder = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        return WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'number' => 'A-2026-00999',
            'status' => 'diagnose',
        ]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/transition-status", [
            'status' => 'kva_versendet',
            'note' => 'KVA erstellt und versendet.',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'kva_versendet');

    expect(WorkOrderStatusEvent::query()
        ->where('work_order_id', $workOrder->id)
        ->where('to_status', 'kva_versendet')
        ->exists())->toBeTrue();

    Event::assertDispatched(WorkOrderStatusChanged::class);

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/transition-status", [
            'status' => 'anfrage',
        ])
        ->assertStatus(409);
});

test('work order show supports include parameter for detail relations', function () {
    $company = Company::factory()->create();
    $user = createWorkOrderActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $workOrder = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        $order = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => 'anfrage',
        ]);

        WorkOrderStatusEvent::query()->create([
            'work_order_id' => $order->id,
            'from_status' => null,
            'to_status' => 'anfrage',
            'created_at' => now(),
        ]);

        return $order;
    });

    $this->actingAs($user)
        ->getJson("/api/v1/work-orders/{$workOrder->id}?include=customer,vehicle,status_events")
        ->assertOk()
        ->assertJsonPath('data.customer.id', $customer->id)
        ->assertJsonPath('data.vehicle.plate', $vehicle->plate)
        ->assertJsonCount(1, 'data.status_events');
});

test('work order number allocator stays gapless across rapid allocations', function () {
    $company = Company::factory()->create([
        'settings' => array_merge(
            is_array(Company::factory()->make()->settings) ? Company::factory()->make()->settings : [],
            ['work_order_prefix' => 'A'],
        ),
    ]);

    TenantCounter::query()->create([
        'company_id' => $company->id,
        'counter_key' => 'work_order_'.now()->format('Y'),
        'value' => 0,
    ]);

    $allocator = app(WorkOrderNumberAllocator::class);

    $numbers = withTenant($company, function () use ($allocator, $company): array {
        return [
            $allocator->next($company),
            $allocator->next($company),
            $allocator->next($company),
        ];
    });

    expect($numbers[0])->toEndWith('-00001')
        ->and($numbers[1])->toEndWith('-00002')
        ->and($numbers[2])->toEndWith('-00003')
        ->and(collect($numbers)->unique()->count())->toBe(3);
});

test('work order from another tenant is not accessible', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    $userB = createWorkOrderActor($companyB);
    $customerA = Customer::factory()->create(['company_id' => $companyA->id]);
    $vehicleA = Vehicle::factory()->create([
        'company_id' => $companyA->id,
        'customer_id' => $customerA->id,
    ]);

    $workOrder = withTenant($companyA, function () use ($companyA, $customerA, $vehicleA): WorkOrder {
        return WorkOrder::factory()->create([
            'company_id' => $companyA->id,
            'customer_id' => $customerA->id,
            'vehicle_id' => $vehicleA->id,
        ]);
    });

    $this->actingAs($userB)
        ->getJson("/api/v1/work-orders/{$workOrder->id}")
        ->assertNotFound();
});
