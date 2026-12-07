<?php

namespace App\Domain\WorkOrders\Actions;

use App\Domain\WorkOrders\WorkOrderTotalsCalculator;
use App\Models\WorkOrder;

final class RecalculateWorkOrderTotals
{
    public function __construct(private readonly WorkOrderTotalsCalculator $calculator) {}

    public function execute(WorkOrder $workOrder): WorkOrder
    {
        $items = $workOrder->items()->orderBy('position')->get();
        $totals = $this->calculator->calculate($items);

        $workOrder->update(['totals' => $totals]);
        $workOrder->refresh();

        return $workOrder;
    }
}
