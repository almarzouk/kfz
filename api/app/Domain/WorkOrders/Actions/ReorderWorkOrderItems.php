<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ReorderWorkOrderItems
{
    /**
     * @param  list<string>  $orderedIds
     */
    public function execute(WorkOrder $workOrder, array $orderedIds): void
    {
        $existingIds = $workOrder->items()->orderBy('position')->pluck('id')->all();

        if (count($orderedIds) !== count($existingIds) || array_diff($orderedIds, $existingIds) !== []) {
            throw new ConflictHttpException('Ungültige Positionsreihenfolge.');
        }

        foreach ($orderedIds as $index => $id) {
            WorkOrderItem::query()
                ->where('work_order_id', $workOrder->id)
                ->where('id', $id)
                ->update(['position' => -1 * ($index + 1)]);
        }

        foreach ($orderedIds as $index => $id) {
            WorkOrderItem::query()
                ->where('work_order_id', $workOrder->id)
                ->where('id', $id)
                ->update(['position' => $index + 1]);
        }
    }
}
