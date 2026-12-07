<?php

namespace App\Domain\Billing\Payments;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;

final class PaymentStatusCalculator
{
    public function totalPaidCents(BillingDocument $document): int
    {
        if ($document->relationLoaded('payments')) {
            return (int) $document->payments->sum('amount_cents');
        }

        return (int) $document->payments()->sum('amount_cents');
    }

    public function grossCents(BillingDocument $document): int
    {
        $totals = is_array($document->totals) ? $document->totals : [];

        return (int) ($totals['gross_cents'] ?? 0);
    }

    public function openCents(BillingDocument $document): int
    {
        return max(0, $this->grossCents($document) - $this->totalPaidCents($document));
    }

    public function isReceivable(BillingDocument $document): bool
    {
        $type = $document->type instanceof BillingDocumentType
            ? $document->type
            : BillingDocumentType::tryFrom((string) $document->type);

        if ($type !== BillingDocumentType::Invoice && $type !== BillingDocumentType::SubscriptionInvoice) {
            return false;
        }

        $status = $document->status instanceof BillingDocumentStatus
            ? $document->status
            : BillingDocumentStatus::tryFrom((string) $document->status);

        if ($status === null || in_array($status, [BillingDocumentStatus::Draft, BillingDocumentStatus::Cancelled], true)) {
            return false;
        }

        return $this->openCents($document) > 0;
    }

    public function computeStatus(BillingDocument $document): BillingDocumentStatus
    {
        $current = $document->status instanceof BillingDocumentStatus
            ? $document->status
            : BillingDocumentStatus::from((string) $document->status);

        if (in_array($current, [BillingDocumentStatus::Draft, BillingDocumentStatus::Cancelled], true)) {
            return $current;
        }

        $open = $this->openCents($document);
        $paid = $this->totalPaidCents($document);

        if ($open <= 0 && $paid > 0) {
            return BillingDocumentStatus::Paid;
        }

        if ($paid > 0 && $open > 0) {
            if ($document->due_date !== null && $document->due_date->isPast()) {
                return BillingDocumentStatus::Overdue;
            }

            return BillingDocumentStatus::PartiallyPaid;
        }

        if ($document->due_date !== null && $document->due_date->isPast()) {
            return BillingDocumentStatus::Overdue;
        }

        if ($current === BillingDocumentStatus::Sent) {
            return BillingDocumentStatus::Sent;
        }

        return BillingDocumentStatus::Finalized;
    }

    public function refreshStatus(BillingDocument $document): BillingDocument
    {
        $next = $this->computeStatus($document);

        if ($document->status !== $next) {
            $document->update(['status' => $next]);
        }

        return $document->fresh(['payments']);
    }
}
