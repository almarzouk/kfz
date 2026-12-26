<?php

namespace App\Http\Resources\WorkOrders;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrder */
class WorkOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = WorkOrderStatus::tryFrom($this->status);

        return [
            'id' => $this->id,
            'number' => $this->number,
            'customer_id' => $this->customer_id,
            'vehicle_id' => $this->vehicle_id,
            'status' => $this->status,
            'status_label' => $status?->label(),
            'priority' => $this->priority,
            'source' => $this->source,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'due_at' => $this->due_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'customer_wishes' => $this->customer_wishes,
            'internal_notes' => $this->internal_notes,
            'totals' => $this->totals,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'display_name' => $this->customer ? CustomerDisplayName::for($this->customer) : null,
            ]),
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle?->id,
                'plate' => $this->vehicle?->plate,
                'brand' => $this->vehicle?->brand,
                'color' => $this->vehicle?->color,
                'model' => $this->vehicle?->model,
            ]),
            'status_events' => WorkOrderStatusEventResource::collection(
                $this->whenLoaded('statusEvents'),
            ),
            'items' => WorkOrderItemResource::collection(
                $this->whenLoaded('items'),
            ),
            'tasks' => WorkOrderTaskResource::collection(
                $this->whenLoaded('tasks'),
            ),
            'media' => WorkOrderMediaResource::collection(
                $this->whenLoaded('media'),
            ),
            'comments' => WorkOrderCommentResource::collection(
                $this->whenLoaded('comments'),
            ),
            'allowed_next_statuses' => $status?->allowedNextStatuses() ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
