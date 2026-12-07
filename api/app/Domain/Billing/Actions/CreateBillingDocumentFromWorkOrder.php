<?php

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\BillingSnapshotBuilder;
use App\Domain\Billing\BillingTotalsCalculator;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Support\Facades\DB;

final class CreateBillingDocumentFromWorkOrder
{
    public function __construct(
        private readonly BillingTotalsCalculator $totalsCalculator,
        private readonly BillingSnapshotBuilder $snapshotBuilder,
    ) {}

    public function execute(
        Company $company,
        WorkOrder $workOrder,
        BillingDocumentType $type,
    ): BillingDocument {
        return DB::transaction(function () use ($company, $workOrder, $type): BillingDocument {
            $workOrder->load(['customer', 'vehicle', 'items']);

            $document = BillingDocument::query()->create([
                'type' => $type,
                'status' => BillingDocumentStatus::Draft,
                'customer_id' => $workOrder->customer_id,
                'vehicle_id' => $workOrder->vehicle_id,
                'work_order_id' => $workOrder->id,
                'issue_date' => now()->toDateString(),
                'service_date' => $workOrder->completed_at?->toDateString() ?? now()->toDateString(),
                'due_date' => $type === BillingDocumentType::Invoice
                    ? now()->addDays(14)->toDateString()
                    : null,
                'valid_until' => $type === BillingDocumentType::Quote
                    ? now()->addDays(30)->toDateString()
                    : null,
            ]);

            $billableItems = $workOrder->items->filter(
                fn (WorkOrderItem $item): bool => $item->type !== WorkOrderItem::TYPE_TEXT,
            );

            foreach ($billableItems as $item) {
                BillingDocumentItem::query()->create([
                    'document_id' => $document->id,
                    'position' => $item->position,
                    'type' => $item->type,
                    'title' => $item->title,
                    'description' => $item->description,
                    'qty' => $item->qty,
                    'unit' => $item->unit,
                    'unit_price_cents' => $item->unit_price_cents,
                    'vat_rate' => $item->vat_rate,
                    'discount_percent' => $item->discount_percent,
                    'source_item_id' => $item->id,
                ]);
            }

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
