<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\WorkOrder;
use App\Models\WorkOrderItem;

final class CreateWorkOrderItem
{
    public function __construct(
        private readonly RecalculateWorkOrderTotals $recalculateTotals,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(WorkOrder $workOrder, array $payload): WorkOrderItem
    {
        $position = (int) ($payload['position'] ?? ($workOrder->items()->max('position') ?? 0) + 1);

        $item = WorkOrderItem::query()->create([
            'work_order_id' => $workOrder->id,
            'position' => $position,
            'type' => $payload['type'],
            'title' => $payload['title'],
            'description' => $payload['description'] ?? null,
            'qty' => $payload['qty'] ?? 1,
            'unit' => $payload['unit'] ?? 'Stk',
            'unit_price_cents' => $payload['unit_price_cents'] ?? 0,
            'vat_rate' => $payload['vat_rate'] ?? 19.00,
            'discount_percent' => $payload['discount_percent'] ?? 0,
            'labor_minutes_est' => $payload['labor_minutes_est'] ?? null,
            'labor_minutes_actual' => $payload['labor_minutes_actual'] ?? null,
            'approval_status' => $payload['approval_status'] ?? WorkOrderItem::APPROVAL_NOT_REQUIRED,
        ]);

        $this->recalculateTotals->execute($workOrder);

        return $item->refresh();
    }
}
