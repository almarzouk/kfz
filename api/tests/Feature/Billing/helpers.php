<?php

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Support\Facades\Http;

function fakeGotenbergBillingPdf(?string $html = null): void
{
    Http::fake([
        '*' => function ($request) use ($html) {
            $body = $request->body();
            $embedded = $html ?? (is_string($body) ? strip_tags($body) : 'billing-pdf');

            return Http::response(
                "%PDF-1.4\n{$embedded}",
                200,
                ['Content-Type' => 'application/pdf'],
            );
        },
    ]);
}

function createBillingActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

function createWorkOrderWithItems(Company $company): WorkOrder
{
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    return withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => 'abgeschlossen',
            'completed_at' => now(),
        ]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 1,
            'type' => WorkOrderItem::TYPE_LABOR,
            'title' => 'Arbeitszeit',
            'qty' => 2,
            'unit' => 'Std',
            'unit_price_cents' => 8500,
            'vat_rate' => 19.00,
        ]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 2,
            'type' => WorkOrderItem::TYPE_PART,
            'title' => 'Ölfilter',
            'qty' => 1,
            'unit' => 'Stk',
            'unit_price_cents' => 2500,
            'vat_rate' => 19.00,
        ]);

        return $workOrder;
    });
}
