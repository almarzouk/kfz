<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\WorkOrderItem;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class UpdateWorkOrderItem
{
    public function __construct(
        private readonly RecalculateWorkOrderTotals $recalculateTotals,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(WorkOrderItem $item, array $payload): WorkOrderItem
    {
        if ($item->isApprovalLocked()) {
            $lockedFields = ['qty', 'unit_price_cents', 'vat_rate', 'discount_percent', 'type'];
            foreach ($lockedFields as $field) {
                if (array_key_exists($field, $payload) && $payload[$field] != $item->getAttribute($field)) {
                    throw new ConflictHttpException('Position ist nach Freigabeentscheidung gesperrt.');
                }
            }
        }

        $item->fill([
            'type' => $payload['type'] ?? $item->type,
            'title' => $payload['title'] ?? $item->title,
            'description' => array_key_exists('description', $payload) ? $payload['description'] : $item->description,
            'qty' => $payload['qty'] ?? $item->qty,
            'unit' => $payload['unit'] ?? $item->unit,
            'unit_price_cents' => $payload['unit_price_cents'] ?? $item->unit_price_cents,
            'vat_rate' => $payload['vat_rate'] ?? $item->vat_rate,
            'discount_percent' => $payload['discount_percent'] ?? $item->discount_percent,
            'labor_minutes_est' => array_key_exists('labor_minutes_est', $payload) ? $payload['labor_minutes_est'] : $item->labor_minutes_est,
            'labor_minutes_actual' => array_key_exists('labor_minutes_actual', $payload) ? $payload['labor_minutes_actual'] : $item->labor_minutes_actual,
            'approval_status' => $payload['approval_status'] ?? $item->approval_status,
        ]);

        if (
            isset($payload['approval_status'])
            && in_array($payload['approval_status'], [WorkOrderItem::APPROVAL_APPROVED, WorkOrderItem::APPROVAL_DECLINED], true)
            && $item->approved_at === null
        ) {
            $item->approved_at = now();
        }

        $item->save();
        $this->recalculateTotals->execute($item->workOrder()->firstOrFail());

        return $item->refresh();
    }
}
