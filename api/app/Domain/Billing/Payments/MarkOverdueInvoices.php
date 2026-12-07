<?php

namespace App\Domain\Billing\Payments;

use App\Domain\Billing\Events\InvoiceOverdue;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use Illuminate\Support\Carbon;

final class MarkOverdueInvoices
{
    public function __construct(private readonly PaymentStatusCalculator $paymentStatusCalculator) {}

    public function execute(?Carbon $asOf = null): int
    {
        $asOf ??= now()->startOfDay();
        $marked = 0;

        BillingDocument::query()
            ->withoutGlobalScopes()
            ->whereIn('type', [BillingDocumentType::Invoice->value, BillingDocumentType::SubscriptionInvoice->value])
            ->whereIn('status', [
                BillingDocumentStatus::Finalized->value,
                BillingDocumentStatus::Sent->value,
                BillingDocumentStatus::PartiallyPaid->value,
            ])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $asOf->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($documents) use (&$marked): void {
                foreach ($documents as $document) {
                    if ($this->paymentStatusCalculator->openCents($document) <= 0) {
                        continue;
                    }

                    if ($document->status === BillingDocumentStatus::Overdue) {
                        continue;
                    }

                    $document->update(['status' => BillingDocumentStatus::Overdue]);
                    InvoiceOverdue::dispatch($document->fresh());
                    $marked++;
                }
            });

        return $marked;
    }
}
