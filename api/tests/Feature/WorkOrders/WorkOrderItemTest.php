<?php

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;

function createWorkOrderItemActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

test('work order item defaults to not_required approval and updates totals', function () {
    $company = Company::factory()->create();
    $user = createWorkOrderItemActor($company);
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
            'status' => 'diagnose',
        ]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/items", [
            'type' => 'labor',
            'title' => 'Bremsen vorne erneuern',
            'qty' => 1.5,
            'unit' => 'Std',
            'unit_price_cents' => 8500,
            'vat_rate' => 19,
        ])
        ->assertCreated()
        ->assertJsonPath('data.approval_status', 'not_required')
        ->assertJsonPath('data.line_net_cents', 12750);

    $workOrder->refresh();

    expect($workOrder->totals['gross_cents'])->toBe(15173);
});

test('work order item reorder persists positions', function () {
    $company = Company::factory()->create();
    $user = createWorkOrderItemActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    [$itemA, $itemB] = withTenant($company, function () use ($company, $customer, $vehicle): array {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);

        $itemA = WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 1,
            'title' => 'A',
        ]);
        $itemB = WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 2,
            'title' => 'B',
        ]);

        return [$itemA, $itemB];
    });

    $workOrderId = $itemA->work_order_id;

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrderId}/items/reorder", [
            'ordered_ids' => [$itemB->id, $itemA->id],
        ])
        ->assertOk()
        ->assertJsonPath('data.0.title', 'B')
        ->assertJsonPath('data.1.title', 'A');
});

test('approved work order item locks pricing fields', function () {
    $company = Company::factory()->create();
    $user = createWorkOrderItemActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $item = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrderItem {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);

        return WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'approval_status' => WorkOrderItem::APPROVAL_APPROVED,
            'approved_at' => now(),
            'unit_price_cents' => 5000,
        ]);
    });

    $this->actingAs($user)
        ->patchJson("/api/v1/work-orders/{$item->work_order_id}/items/{$item->id}", [
            'unit_price_cents' => 6000,
        ])
        ->assertStatus(409);
});
