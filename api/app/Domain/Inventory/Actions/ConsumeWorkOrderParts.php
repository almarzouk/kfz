<?php

namespace App\Domain\Inventory\Actions;

use App\Models\Company;
use App\Models\Part;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Support\Observability\DegradedPath;
use Illuminate\Support\Facades\DB;

final class ConsumeWorkOrderParts
{
    public function __construct(private readonly RecordStockMovement $recordStockMovement) {}

    public function execute(WorkOrder $workOrder, ?User $actor = null): int
    {
        if ($workOrder->stock_consumed_at !== null) {
            return 0;
        }

        return DB::transaction(function () use ($workOrder, $actor): int {
            $workOrder->loadMissing(['items.part']);
            $company = Company::query()->findOrFail($workOrder->company_id);
            $movements = 0;

            foreach ($workOrder->items as $item) {
                if ($item->part_id === null || $item->type !== WorkOrderItem::TYPE_PART) {
                    continue;
                }

                $part = Part::query()->find($item->part_id);
                if ($part === null || ! $part->is_stocked) {
                    continue;
                }

                $locationId = $part->default_location_id
                    ?? StockLocation::query()->orderBy('sort')->value('id');

                if ($locationId === null) {
                    DegradedPath::record([
                        'event' => 'inventory.consumption_skipped',
                        'entity_type' => WorkOrderItem::class,
                        'entity_id' => (string) $item->id,
                        'reason' => 'no_stock_location',
                        'company_id' => (string) $workOrder->company_id,
                    ]);

                    continue;
                }

                $existing = StockMovement::query()
                    ->where('work_order_item_id', $item->id)
                    ->where('type', StockMovement::TYPE_CONSUMPTION)
                    ->exists();

                if ($existing) {
                    continue;
                }

                $this->recordStockMovement->execute($company, [
                    'part_id' => $part->id,
                    'location_id' => $locationId,
                    'type' => StockMovement::TYPE_CONSUMPTION,
                    'qty' => -1 * abs((float) $item->qty),
                    'work_order_item_id' => $item->id,
                    'reference' => $workOrder->number,
                    'note' => 'Auftragsabschluss',
                ], $actor);

                $movements++;
            }

            $workOrder->update(['stock_consumed_at' => now()]);

            return $movements;
        });
    }
}
