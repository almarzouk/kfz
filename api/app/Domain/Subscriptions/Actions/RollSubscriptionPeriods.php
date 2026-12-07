<?php

namespace App\Domain\Subscriptions\Actions;

use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\BillingSnapshotBuilder;
use App\Domain\Billing\BillingTotalsCalculator;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Subscriptions\Support\SubscriptionProductSnapshot;
use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\CustomerSubscription;
use App\Models\SubscriptionPeriodInvoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class RollSubscriptionPeriods
{
    public function __construct(
        private readonly SubscriptionProductSnapshot $periods,
        private readonly BillingTotalsCalculator $totalsCalculator,
        private readonly BillingSnapshotBuilder $snapshotBuilder,
        private readonly FinalizeBillingDocument $finalizeBillingDocument,
    ) {}

    public function execute(?Company $company = null, ?Carbon $asOf = null): int
    {
        $asOf ??= now();
        $processed = 0;

        $query = CustomerSubscription::query()
            ->where('status', CustomerSubscription::STATUS_ACTIVE)
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', $asOf->toDateString());

        if ($company !== null) {
            $query->where('company_id', $company->id);
        }

        foreach ($query->cursor() as $subscription) {
            if ($this->rollOne($subscription, $asOf)) {
                $processed++;
            }
        }

        return $processed;
    }

    private function rollOne(CustomerSubscription $subscription, Carbon $asOf): bool
    {
        return DB::transaction(function () use ($subscription, $asOf): bool {
            $subscription = CustomerSubscription::query()->lockForUpdate()->findOrFail($subscription->id);

            if ($subscription->current_period_end === null
                || $subscription->current_period_end->gt($asOf)) {
                return false;
            }

            $endingPeriodStart = $subscription->current_period_start?->toDateString()
                ?? $subscription->started_at->toDateString();
            $endingPeriodEnd = $subscription->current_period_end->toDateString();

            $this->createPeriodInvoiceIfMissing($subscription, $endingPeriodStart, $endingPeriodEnd);

            if ($subscription->cancel_at !== null && $subscription->cancel_at->lte($asOf)) {
                $subscription->update(['status' => CustomerSubscription::STATUS_ENDED]);

                return true;
            }

            $next = $this->periods->nextPeriod($subscription);
            $subscription->update([
                'current_period_start' => $next['start']->toDateString(),
                'current_period_end' => $next['end']->toDateString(),
            ]);

            return true;
        });
    }

    private function createPeriodInvoiceIfMissing(
        CustomerSubscription $subscription,
        string $periodStart,
        string $periodEnd,
    ): void {
        $exists = SubscriptionPeriodInvoice::query()
            ->where('subscription_id', $subscription->id)
            ->where('period_start', $periodStart)
            ->exists();

        if ($exists) {
            return;
        }

        $company = Company::query()->findOrFail($subscription->company_id);
        $snapshot = $subscription->product_snapshot;
        $priceCents = (int) ($snapshot['price_cents'] ?? 0);

        $document = BillingDocument::query()->create([
            'type' => BillingDocumentType::SubscriptionInvoice->value,
            'status' => BillingDocumentStatus::Draft,
            'customer_id' => $subscription->customer_id,
            'vehicle_id' => $subscription->vehicle_id,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'footer_text' => (string) ($snapshot['terms'] ?? ''),
        ]);

        BillingDocumentItem::query()->create([
            'document_id' => $document->id,
            'position' => 1,
            'type' => 'fee',
            'title' => (string) ($snapshot['name'] ?? 'Abo-Leistung'),
            'description' => "Leistungszeitraum {$periodStart} – {$periodEnd}",
            'qty' => 1,
            'unit' => 'Monat',
            'unit_price_cents' => $priceCents,
            'vat_rate' => 19,
            'discount_percent' => 0,
        ]);

        $document->load('items');
        $document->update([
            'totals' => $this->snapshotBuilder->buildTotals(
                $this->totalsCalculator,
                $document->items,
                $company,
            ),
        ]);

        $this->finalizeBillingDocument->execute($company, $document);

        SubscriptionPeriodInvoice::query()->create([
            'subscription_id' => $subscription->id,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'billing_document_id' => $document->id,
        ]);
    }
}
