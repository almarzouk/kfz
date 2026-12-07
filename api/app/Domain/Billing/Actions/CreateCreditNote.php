<?php

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\BillingSnapshotBuilder;
use App\Domain\Billing\BillingTotalsCalculator;
use App\Domain\Billing\Exceptions\BillingDocumentException;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateCreditNote
{
    public function __construct(
        private readonly FinalizeBillingDocument $finalizeBillingDocument,
        private readonly BillingTotalsCalculator $totalsCalculator,
        private readonly BillingSnapshotBuilder $snapshotBuilder,
    ) {}

    public function execute(Company $company, BillingDocument $invoice, ?User $creator = null): BillingDocument
    {
        $invoiceType = $invoice->type instanceof BillingDocumentType
            ? $invoice->type
            : BillingDocumentType::from((string) $invoice->type);

        if ($invoiceType !== BillingDocumentType::Invoice || ! $invoice->isFinalized()) {
            throw BillingDocumentException::invalidCreditNoteSource();
        }

        return DB::transaction(function () use ($company, $invoice, $creator): BillingDocument {
            $invoice->load('items');

            $creditNote = BillingDocument::query()->create([
                'type' => BillingDocumentType::CreditNote,
                'status' => BillingDocumentStatus::Draft,
                'customer_id' => $invoice->customer_id,
                'vehicle_id' => $invoice->vehicle_id,
                'work_order_id' => $invoice->work_order_id,
                'related_document_id' => $invoice->id,
                'customer_snapshot' => $invoice->customer_snapshot,
                'vehicle_snapshot' => $invoice->vehicle_snapshot,
                'issue_date' => now()->toDateString(),
                'service_date' => $invoice->service_date,
            ]);

            foreach ($invoice->items as $item) {
                BillingDocumentItem::query()->create([
                    'document_id' => $creditNote->id,
                    'position' => $item->position,
                    'type' => $item->type,
                    'title' => $item->title,
                    'description' => $item->description,
                    'qty' => bcmul((string) $item->qty, '-1', 2),
                    'unit' => $item->unit,
                    'unit_price_cents' => $item->unit_price_cents,
                    'vat_rate' => $item->vat_rate,
                    'discount_percent' => $item->discount_percent,
                    'source_item_id' => $item->source_item_id,
                ]);
            }

            $creditNote->load('items');
            $creditNote->update([
                'totals' => $this->snapshotBuilder->buildTotals(
                    $this->totalsCalculator,
                    $creditNote->items,
                    $company,
                ),
            ]);

            return $this->finalizeBillingDocument->execute(
                $company,
                $creditNote->fresh(['items', 'customer', 'vehicle']),
                $creator,
            );
        });
    }
}
