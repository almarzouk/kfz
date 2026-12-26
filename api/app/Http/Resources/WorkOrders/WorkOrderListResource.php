<?php

namespace App\Http\Resources\WorkOrders;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkOrder */
class WorkOrderListResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = WorkOrderStatus::tryFrom($this->status);

        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'status_label' => $status?->label(),
            'priority' => $this->priority,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'customer_display_name' => $this->whenLoaded(
                'customer',
                fn (): ?string => $this->customer ? CustomerDisplayName::for($this->customer) : null,
            ),
            'vehicle_plate' => $this->whenLoaded('vehicle', fn () => $this->vehicle?->plate),
            'vehicle_model' => $this->whenLoaded('vehicle', fn () => trim(($this->vehicle->brand ?? '').' '.($this->vehicle->model ?? ''))),
            'vehicle_color' => $this->whenLoaded('vehicle', fn () => $this->vehicle?->color),
            'gross_cents' => is_array($this->totals) ? ($this->totals['gross_cents'] ?? null) : null,
            'allowed_next_statuses' => $status?->allowedNextStatuses() ?? [],
            'has_pending_approval' => $this->when(
                $this->relationLoaded('items'),
                fn () => $this->items->contains(
                    fn ($item): bool => $item->approval_status === WorkOrderItem::APPROVAL_PENDING,
                ),
            ),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
