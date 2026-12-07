<?php

namespace App\Http\Resources\ServiceSchedules;

use App\Domain\Automation\Schedules\ServiceType;
use App\Domain\Vehicles\Support\ServiceDueDateFormatter;
use App\Models\ServiceSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceSchedule */
class ServiceScheduleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $type = ServiceType::tryFrom($this->service_type);

        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'service_type' => $this->service_type,
            'service_type_label' => $type?->label() ?? $this->service_type,
            'last_done_at' => $this->last_done_at?->toDateString(),
            'last_done_km' => $this->last_done_km,
            'interval_months' => $this->interval_months,
            'interval_km' => $this->interval_km,
            'next_due_at' => $this->next_due_at?->toDateString(),
            'next_due_km' => $this->next_due_km,
            'forecast_km_per_day' => $this->forecast_km_per_day !== null
                ? (float) $this->forecast_km_per_day
                : null,
            'due' => app(ServiceDueDateFormatter::class)->format($this->next_due_at, $type?->label()),
            'source' => $this->source,
        ];
    }
}
