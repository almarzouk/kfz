<?php

namespace App\Http\Resources\WorkOrders;

use App\Domain\WorkOrders\WorkOrderTotalsCalculator;
use App\Models\WorkOrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrderItem */
class WorkOrderItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $calculator = app(WorkOrderTotalsCalculator::class);

        return [
            'id' => $this->id,
            'work_order_id' => $this->work_order_id,
            'position' => $this->position,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'qty' => (float) $this->qty,
            'unit' => $this->unit,
            'unit_price_cents' => $this->unit_price_cents,
            'vat_rate' => (float) $this->vat_rate,
            'discount_percent' => (float) $this->discount_percent,
            'labor_minutes_est' => $this->labor_minutes_est,
            'labor_minutes_actual' => $this->labor_minutes_actual,
            'approval_status' => $this->approval_status,
            'approval_locked' => $this->isApprovalLocked(),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'line_net_cents' => $calculator->lineNetCents($this->resource),
            'line_vat_cents' => $calculator->lineVatCents($this->resource),
            'line_gross_cents' => $calculator->lineGrossCents($this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
