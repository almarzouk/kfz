<?php

namespace App\Http\Resources\WorkOrders;

use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\WorkOrderStatusEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrderStatusEvent */
class WorkOrderStatusEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $from = $this->from_status ? WorkOrderStatus::tryFrom($this->from_status) : null;
        $to = WorkOrderStatus::tryFrom($this->to_status);

        return [
            'id' => $this->id,
            'from_status' => $this->from_status,
            'from_status_label' => $from?->label(),
            'to_status' => $this->to_status,
            'to_status_label' => $to?->label(),
            'user_id' => $this->user_id,
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
