<?php

namespace App\Http\Resources\Scheduling;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Appointment */
class AppointmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = AppointmentStatus::tryFrom($this->status);

        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'vehicle_id' => $this->vehicle_id,
            'work_order_id' => $this->work_order_id,
            'title' => $this->title,
            'service_type' => $this->service_type,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'resource_id' => $this->resource_id,
            'assigned_user_id' => $this->assigned_user_id,
            'status' => $this->status,
            'status_label' => $status?->label(),
            'source' => $this->source,
            'notes' => $this->notes,
            'customer_display_name' => $this->whenLoaded(
                'customer',
                fn (): ?string => $this->customer ? CustomerDisplayName::for($this->customer) : null,
            ),
            'vehicle_plate' => $this->whenLoaded('vehicle', fn () => $this->vehicle?->plate),
            'vehicle_label' => $this->whenLoaded(
                'vehicle',
                fn () => trim(($this->vehicle->brand ?? '').' '.($this->vehicle->model ?? '')),
            ),
            'vehicle_color' => $this->whenLoaded('vehicle', fn () => $this->vehicle?->color),
            'work_order_status' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->status),
            'work_order_number' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->number),
            'resource_name' => $this->whenLoaded('resource', fn () => $this->resource?->name),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
