<?php

use App\Domain\Billing\Actions\CreateBillingDocumentFromWorkOrder;
use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\Actions\UpdateBillingDocument;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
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

/** Shared by PaymentTest and DashboardTest (must not live in a single test file). */
function createFinalizedInvoice(Company $company, array $overrides = []): BillingDocument
{
    fakeGotenbergBillingPdf();

    $workOrder = createWorkOrderWithItems($company);

    return withTenant($company, function () use ($company, $workOrder, $overrides): BillingDocument {
        $document = app(CreateBillingDocumentFromWorkOrder::class)->execute(
            $company,
            $workOrder,
            BillingDocumentType::Invoice,
        );

        app(UpdateBillingDocument::class)->execute($company, $document, array_merge([
            'issue_date' => now()->toDateString(),
            'service_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
        ], $overrides));

        return app(FinalizeBillingDocument::class)->execute(
            $company,
            $document->fresh(['items', 'customer', 'vehicle']),
        );
    });
}
