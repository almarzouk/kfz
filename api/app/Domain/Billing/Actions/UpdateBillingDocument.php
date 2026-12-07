<?php

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\BillingSnapshotBuilder;
use App\Domain\Billing\BillingTotalsCalculator;
use App\Domain\Billing\Exceptions\BillingDocumentException;
use App\Models\BillingDocument;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

final class UpdateBillingDocument
{
    public function __construct(
        private readonly BillingTotalsCalculator $totalsCalculator,
        private readonly BillingSnapshotBuilder $snapshotBuilder,
    ) {}

    /**
     * @param array{
     *     issue_date?: string|null,
     *     service_date?: string|null,
     *     due_date?: string|null,
     *     valid_until?: string|null,
     *     payment_terms?: string|null,
     *     footer_text?: string|null
     * } $payload
     */
    public function execute(Company $company, BillingDocument $document, array $payload): BillingDocument
    {
        if (! $document->isDraft()) {
            throw BillingDocumentException::notDraft('update');
        }

        return DB::transaction(function () use ($company, $document, $payload): BillingDocument {
            $document->update([
                'issue_date' => $payload['issue_date'] ?? $document->issue_date,
                'service_date' => $payload['service_date'] ?? $document->service_date,
                'due_date' => array_key_exists('due_date', $payload) ? $payload['due_date'] : $document->due_date,
                'valid_until' => array_key_exists('valid_until', $payload) ? $payload['valid_until'] : $document->valid_until,
                'payment_terms' => array_key_exists('payment_terms', $payload) ? $payload['payment_terms'] : $document->payment_terms,
                'footer_text' => array_key_exists('footer_text', $payload) ? $payload['footer_text'] : $document->footer_text,
            ]);

            $document->load('items');
            $document->update([
                'totals' => $this->snapshotBuilder->buildTotals(
                    $this->totalsCalculator,
                    $document->items,
                    $company,
                ),
            ]);

            return $document->fresh(['items', 'customer', 'vehicle', 'workOrder']);
        });
    }
}
