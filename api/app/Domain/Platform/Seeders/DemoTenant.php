<?php

namespace App\Domain\Platform\Seeders;

use App\Domain\Automation\Engine\AutomationTick;
use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Automation\Seeders\SeedStarterRecipes;
use App\Domain\Billing\Actions\CreateBillingDocumentFromWorkOrder;
use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\Actions\UpdateBillingDocument;
use App\Domain\Billing\Payments\RecordPayment;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\Appointment;
use App\Models\AutomationOccurrence;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\RevenueAttribution;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Seeds dashboard-relevant demo data for the Zunfta tenant.
 */
final class DemoTenant
{
    public function seed(Company $company): void
    {
        if (Payment::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        Http::fake([
            '*' => Http::response("%PDF-1.4\nbilling", 200, ['Content-Type' => 'application/pdf']),
        ]);

        $company->update([
            'name' => 'Zunfta',
            'legal_name' => 'Zunfta GmbH',
            'phone' => '+49 30 12345678',
        ]);

        app(SeedStarterRecipes::class)->execute($company);

        $customers = Customer::query()->where('company_id', $company->id)->limit(30)->get();
        $vehicles = Vehicle::query()->where('company_id', $company->id)->limit(45)->get();
        $owner = User::withoutCompanyScope()->where('company_id', $company->id)->first();

        $this->seedTodayAppointments($company, $customers, $vehicles);
        $this->seedWorkOrderStates($company, $customers, $vehicles);
        $this->seedBilling($company, $owner);
        $this->seedAutomations($company, $vehicles, $customers);
    }

    private function seedTodayAppointments(Company $company, $customers, $vehicles): void
    {
        if (Appointment::query()->where('company_id', $company->id)->whereDate('starts_at', today())->exists()) {
            return;
        }

        $resources = WorkshopResource::query()->where('company_id', $company->id)->get();

        if ($resources->isEmpty()) {
            $resources = collect([
                WorkshopResource::query()->create([
                    'company_id' => $company->id,
                    'name' => 'Hebebühne 1',
                    'type' => 'lift',
                    'capacity' => 1,
                ]),
                WorkshopResource::query()->create([
                    'company_id' => $company->id,
                    'name' => 'Hebebühne 2',
                    'type' => 'lift',
                    'capacity' => 1,
                ]),
            ]);
        }

        $slots = [
            [9, 0, 10, 0, 'HU / AU'],
            [10, 30, 11, 30, 'Inspektion'],
            [13, 0, 14, 30, 'Bremsen service'],
            [15, 0, 16, 0, 'Ölwechsel'],
        ];

        foreach ($slots as $index => [$startH, $startM, $endH, $endM, $title]) {
            $customer = $customers->get($index % max(1, $customers->count()));
            $vehicle = $vehicles->get($index % max(1, $vehicles->count()));

            if ($customer === null || $vehicle === null) {
                continue;
            }

            Appointment::query()->create([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'resource_id' => $resources->get($index % $resources->count())?->id,
                'title' => $title,
                'service_type' => ServiceType::Inspection->value,
                'starts_at' => today()->setTime($startH, $startM),
                'ends_at' => today()->setTime($endH, $endM),
                'status' => $index === 0 ? 'confirmed' : 'scheduled',
                'source' => 'manual',
            ]);
        }
    }

    private function seedWorkOrderStates(Company $company, $customers, $vehicles): void
    {
        if (WorkOrder::query()->where('company_id', $company->id)->where('status', WorkOrderStatus::KvaVersendet->value)->exists()) {
            return;
        }

        $customer = $customers->first();
        $vehicle = $vehicles->first();

        if ($customer === null || $vehicle === null) {
            return;
        }

        $pendingApproval = WorkOrder::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'number' => 'A-2026-90001',
            'status' => WorkOrderStatus::KvaVersendet->value,
            'priority' => 'normal',
            'totals' => ['gross_cents' => 118000],
        ]);

        WorkOrderItem::query()->create([
            'company_id' => $company->id,
            'work_order_id' => $pendingApproval->id,
            'position' => 1,
            'type' => WorkOrderItem::TYPE_LABOR,
            'title' => 'Bremsbeläge vorne erneuern',
            'qty' => 1.5,
            'unit' => 'Std',
            'unit_price_cents' => 9500,
            'vat_rate' => 19,
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);

        WorkOrderItem::query()->create([
            'company_id' => $company->id,
            'work_order_id' => $pendingApproval->id,
            'position' => 2,
            'type' => WorkOrderItem::TYPE_PART,
            'title' => 'Bremsbelag-Satz vorne',
            'qty' => 1,
            'unit' => 'Satz',
            'unit_price_cents' => 8900,
            'vat_rate' => 19,
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);

        WorkOrder::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'number' => 'A-2026-90002',
            'status' => WorkOrderStatus::FertigZurAbholung->value,
            'priority' => 'normal',
            'totals' => ['gross_cents' => 95000],
        ]);
    }

    private function seedBilling(Company $company, ?User $owner): void
    {
        $workOrder = WorkOrder::query()
            ->where('company_id', $company->id)
            ->where('number', 'A-2026-00005')
            ->first();

        if ($workOrder === null) {
            return;
        }

        $invoice = app(CreateBillingDocumentFromWorkOrder::class)->execute(
            $company,
            $workOrder,
            BillingDocumentType::Invoice,
        );

        app(UpdateBillingDocument::class)->execute($company, $invoice, [
            'issue_date' => now()->startOfMonth()->addDays(3)->toDateString(),
            'service_date' => now()->startOfMonth()->addDays(2)->toDateString(),
            'due_date' => now()->startOfMonth()->addDays(17)->toDateString(),
        ]);

        $finalized = app(FinalizeBillingDocument::class)->execute(
            $company,
            $invoice->fresh(['items', 'customer', 'vehicle']),
        );

        app(RecordPayment::class)->execute($finalized, [
            'method' => Payment::METHOD_UEBERWEISUNG,
            'amount_cents' => 150000,
            'paid_at' => now()->startOfMonth()->addDays(5)->toDateString(),
            'reference' => 'SEED-MTD-1',
        ], $owner);

        app(RecordPayment::class)->execute($finalized, [
            'method' => Payment::METHOD_EC,
            'amount_cents' => 273000,
            'paid_at' => now()->subDays(2)->toDateString(),
            'reference' => 'SEED-MTD-2',
        ], $owner);

        $overdueInvoice = app(CreateBillingDocumentFromWorkOrder::class)->execute(
            $company,
            $workOrder,
            BillingDocumentType::Invoice,
        );

        app(UpdateBillingDocument::class)->execute($company, $overdueInvoice, [
            'issue_date' => now()->subDays(45)->toDateString(),
            'service_date' => now()->subDays(45)->toDateString(),
            'due_date' => now()->subDays(15)->toDateString(),
        ]);

        $overdueFinalized = app(FinalizeBillingDocument::class)->execute(
            $company,
            $overdueInvoice->fresh(['items', 'customer', 'vehicle']),
        );

        $overdueFinalized->update(['status' => BillingDocumentStatus::Overdue->value]);
    }

    private function seedAutomations(Company $company, $vehicles, $customers): void
    {
        if (AutomationOccurrence::query()->where('company_id', $company->id)->exists()) {
            return;
        }

        $vehicle = $vehicles->skip(1)->first() ?? $vehicles->first();
        $customer = $customers->skip(1)->first() ?? $customers->first();

        if ($vehicle === null || $customer === null) {
            return;
        }

        Carbon::setTestNow(now()->subDays(4));

        $record = ServiceRecord::query()->create([
            'company_id' => $company->id,
            'vehicle_id' => $vehicle->id,
            'customer_id' => $customer->id,
            'service_type' => ServiceType::TireChange->value,
            'performed_at' => now()->subDays(4)->toDateString(),
            'source' => ServiceRecord::SOURCE_WORK_ORDER,
        ]);

        ServiceRecorded::dispatch($record);
        app(AutomationTick::class)->execute($company);

        $occurrence = AutomationOccurrence::query()
            ->where('company_id', $company->id)
            ->first();

        if ($occurrence !== null) {
            $occurrence->update(['attributed_revenue_cents' => 89000]);

            $invoice = BillingDocument::query()
                ->where('company_id', $company->id)
                ->where('type', BillingDocumentType::Invoice)
                ->where('status', BillingDocumentStatus::Paid)
                ->first();

            if ($invoice !== null) {
                RevenueAttribution::query()->firstOrCreate(
                    [
                        'billing_document_id' => $invoice->id,
                        'source_type' => RevenueAttribution::SOURCE_AUTOMATION_OCCURRENCE,
                        'source_id' => $occurrence->id,
                    ],
                    [
                        'company_id' => $company->id,
                        'rule_id' => $occurrence->rule_id,
                        'amount_cents' => 89000,
                    ],
                );
            }
        }

        Carbon::setTestNow();
    }
}
