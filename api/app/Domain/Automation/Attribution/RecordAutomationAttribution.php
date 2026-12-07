<?php

namespace App\Domain\Automation\Attribution;

use App\Domain\Billing\States\BillingDocumentType;
use App\Models\AutomationOccurrence;
use App\Models\BillingDocument;
use App\Models\RevenueAttribution;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class RecordAutomationAttribution
{
    public function forPaidInvoice(BillingDocument $document): ?RevenueAttribution
    {
        $type = $document->type instanceof BillingDocumentType
            ? $document->type
            : BillingDocumentType::tryFrom((string) $document->type);

        if ($type !== BillingDocumentType::Invoice || $document->work_order_id === null) {
            return null;
        }

        $occurrence = AutomationOccurrence::query()
            ->with(['rule', 'convertedAppointment'])
            ->where('status', AutomationOccurrence::STATUS_CONVERTED)
            ->whereHas('convertedAppointment', fn ($query) => $query->where('work_order_id', $document->work_order_id))
            ->whereDoesntHave('revenueAttributions', fn ($query) => $query->where('billing_document_id', $document->id))
            ->orderByDesc('updated_at')
            ->first();

        if ($occurrence === null) {
            return null;
        }

        $rule = $occurrence->rule;

        if ($rule !== null && ! $this->withinAttributionWindow($occurrence, $document, $rule->attribution_days)) {
            return null;
        }

        $amountCents = $this->netAmountCents($document);

        if ($amountCents <= 0) {
            return null;
        }

        return DB::transaction(function () use ($document, $occurrence, $amountCents): ?RevenueAttribution {
            $existing = RevenueAttribution::query()
                ->where('billing_document_id', $document->id)
                ->where('source_type', RevenueAttribution::SOURCE_AUTOMATION_OCCURRENCE)
                ->where('source_id', $occurrence->id)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $attribution = RevenueAttribution::query()->create([
                'company_id' => $document->company_id,
                'source_type' => RevenueAttribution::SOURCE_AUTOMATION_OCCURRENCE,
                'source_id' => $occurrence->id,
                'billing_document_id' => $document->id,
                'rule_id' => $occurrence->rule_id,
                'amount_cents' => $amountCents,
            ]);

            $occurrence->update([
                'attributed_revenue_cents' => ($occurrence->attributed_revenue_cents ?? 0) + $amountCents,
            ]);

            return $attribution;
        });
    }

    private function withinAttributionWindow(
        AutomationOccurrence $occurrence,
        BillingDocument $document,
        int $attributionDays,
    ): bool {
        $anchor = $occurrence->updated_at ?? $occurrence->created_at ?? now();
        $paidAt = $document->payments()->orderByDesc('paid_at')->value('paid_at');

        if ($paidAt === null) {
            return true;
        }

        $paidDate = Carbon::parse($paidAt);

        return $paidDate->lessThanOrEqualTo($anchor->copy()->addDays($attributionDays));
    }

    private function netAmountCents(BillingDocument $document): int
    {
        $totals = is_array($document->totals) ? $document->totals : [];

        return (int) ($totals['net_cents'] ?? $totals['gross_cents'] ?? $totals['total_cents'] ?? 0);
    }
}
