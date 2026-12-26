<?php

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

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

test('cancelled appointments neither count as open today nor as booked time', function () {
    // 23:30 UTC on the 9th is already the 10th in Germany.
    Carbon::setTestNow('2026-06-09 23:30:00');

    $company = Company::factory()->create();
    $user = createBillingActor($company);

    withTenant($company, function () use ($company): void {
        $lift = WorkshopResource::query()->create(['name' => 'Hebebühne 1', 'kind' => 'lift', 'capacity' => 1, 'active' => true]);

        foreach (['storniert', 'erschienen', 'bestaetigt'] as $status) {
            Appointment::factory()->create([
                'company_id' => $company->id,
                'resource_id' => $lift->id,
                'starts_at' => '2026-06-10 08:00:00',
                'ends_at' => '2026-06-10 10:00:00',
                'status' => $status,
            ]);
        }
    });

    $response = $this->actingAs($user)->getJson('/api/v1/dashboard')->assertOk();

    expect($response->json('data.kpis.today_appointments_count'))->toBe(2)
        ->and($response->json('data.kpis.today_appointments_open_count'))->toBe(1)
        ->and($response->json('data.utilization.days.0.date'))->toBe('2026-06-10')
        ->and($response->json('data.utilization.days.0.booked_minutes'))->toBe(240);
});

test('dashboard series returns revenue, orders, lifts, pipeline and waiting approvals of the own workshop', function () {
    Carbon::setTestNow('2026-06-10 10:00:00');

    ['companyA' => $company, 'companyB' => $other] = createTenantPair();
    $user = createBillingActor($company);

    foreach ([[$company, 10000], [$other, 77700]] as [$tenant, $cents]) {
        $invoice = createFinalizedInvoice($tenant);

        withTenant($tenant, function () use ($tenant, $invoice, $cents): void {
            Payment::factory()->create([
                'company_id' => $tenant->id, 'document_id' => $invoice->id,
                'amount_cents' => $cents, 'paid_at' => '2026-06-08', 'method' => 'ec',
            ]);
            Payment::factory()->create([
                'company_id' => $tenant->id, 'document_id' => $invoice->id,
                'amount_cents' => 4000, 'paid_at' => '2026-06-01', 'method' => 'bar',
            ]);
        });
    }

    withTenant($company, function () use ($company): void {
        $lift = WorkshopResource::query()->create(['name' => 'Hebebühne 1', 'kind' => 'lift', 'capacity' => 1, 'active' => true]);
        Appointment::factory()->create([
            'company_id' => $company->id, 'resource_id' => $lift->id, 'status' => 'erschienen',
            'starts_at' => '2026-06-09 08:00:00', 'ends_at' => '2026-06-09 12:00:00',
        ]);
        $order = WorkOrder::factory()->create(['company_id' => $company->id, 'status' => 'kva_versendet']);
        WorkOrderItem::factory()->create([
            'company_id' => $company->id, 'work_order_id' => $order->id,
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);
    });

    $data = $this->actingAs($user)->getJson('/api/v1/dashboard/series?range=7d')->assertOk()->json('data');

    expect($data['revenue'])->toHaveCount(7)
        ->and(array_sum(array_column($data['revenue'], 'cents')))->toBe(10000)
        ->and(array_sum(array_column($data['revenue'], 'previous_cents')))->toBe(4000)
        ->and($data['by_method'])->toBe([['method' => 'ec', 'cents' => 10000, 'count' => 1]])
        ->and(array_sum(array_column($data['orders'], 'received')))->toBeGreaterThanOrEqual(1)
        // Four hours on one lift, five working days of eight hours.
        ->and($data['lifts'][0]['percent'])->toBe(10)
        ->and(collect($data['pipeline'])->firstWhere('status', 'kva_versendet')['count'])->toBe(1)
        ->and($data['approvals'])->toHaveCount(1)
        ->and($data['approvals'][0]['positions'])->toBe(1);
});

test('dashboard series has one bucket per day, week or month and rejects other ranges', function () {
    $company = Company::factory()->create();
    $user = createBillingActor($company);

    foreach (['7d' => 7, '30d' => 30, '90d' => 13, '12m' => 12] as $range => $buckets) {
        $this->actingAs($user)
            ->getJson('/api/v1/dashboard/series?range='.$range)
            ->assertOk()
            ->assertJsonCount($buckets, 'data.revenue')
            ->assertJsonCount($buckets, 'data.orders');
    }

    $this->actingAs($user)->getJson('/api/v1/dashboard/series?range=5y')->assertUnprocessable();
});

test('dashboard series requires dashboard.view permission', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'mechanic');

    $this->actingAs($user)->getJson('/api/v1/dashboard/series')->assertForbidden();
});

test('dashboard series keeps the payments from roles that may not see receivables', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $invoice = createFinalizedInvoice($company);
    withTenant($company, fn () => Payment::factory()->create([
        'company_id' => $company->id, 'document_id' => $invoice->id,
        'amount_cents' => 5000, 'paid_at' => now()->toDateString(), 'method' => 'ec',
    ]));

    foreach (['manager' => false, 'service_advisor' => false, 'office' => true, 'owner' => true] as $role => $sees) {
        $user = User::factory()->create(['company_id' => $company->id]);
        assignTenantRole($user, $role);

        $data = $this->actingAs($user)->getJson('/api/v1/dashboard/series?range=7d')->assertOk()->json('data');

        expect($data['revenue'] !== [])->toBe($sees, $role)
            ->and($data['by_method'] !== [])->toBe($sees, $role)
            ->and($data['orders'])->toHaveCount(7);
    }
});
