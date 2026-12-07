<?php

namespace App\Http\Resources\WorkOrders;

use App\Models\WorkOrderTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrderTask */
class WorkOrderTaskResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_order_id' => $this->work_order_id,
            'work_order_item_id' => $this->work_order_item_id,
            'title' => $this->title,
            'assigned_user_id' => $this->assigned_user_id,
            'done_at' => $this->done_at?->toIso8601String(),
            'done_by' => $this->done_by,
            'is_done' => $this->isDone(),
            'source' => $this->source,
            'due_at' => $this->due_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
