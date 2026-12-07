<?php

namespace App\Http\Resources\People;

use App\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TimeEntry */
final class TimeEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_name' => $this->whenLoaded('employee', fn () => $this->employee?->displayName()),
            'kind' => $this->kind->value,
            'work_order_id' => $this->work_order_id,
            'work_order_number' => $this->whenLoaded('workOrder', fn () => $this->workOrder?->number),
            'work_order_item_id' => $this->work_order_item_id,
            'started_at' => $this->started_at->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'duration_seconds' => $this->durationSeconds(),
            'source' => $this->source->value,
            'adjusted_from_id' => $this->adjusted_from_id,
            'adjusted_by' => $this->adjusted_by,
            'adjustment_note' => $this->adjustment_note,
            'is_running' => $this->isRunning(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
