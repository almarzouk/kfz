<?php

use App\Models\Company;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;

test('dashboard endpoint returns populated kpis for seeded tenant', function () {
    $company = Company::factory()->create();
    $user = createBillingActor($company);

    createFinalizedInvoice($company);
    createFinalizedInvoice($company, [
        'due_date' => now()->subDays(10)->toDateString(),
    ]);

    withTenant($company, function () use ($company): void {
        $workOrder = WorkOrder::factory()->create(['company_id' => $company->id]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);
    });

    $response = $this->actingAs($user)
        ->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'kpis' => [
                    'revenue_mtd_cents',
                    'open_approvals_count',
                    'overdue_invoices_cents',
                    'today_appointments_count',
                    'open_work_orders_count',
                    'open_invoices_count',
                ],
                'automation',
                'today',
                'utilization',
                'recent_orders',
            ],
        ]);

    expect($response->json('data.kpis.open_approvals_count'))->toBeGreaterThan(0);
});

test('dashboard requires dashboard.view permission', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'mechanic');

    $this->actingAs($user)
        ->getJson('/api/v1/dashboard')
        ->assertForbidden();
});
