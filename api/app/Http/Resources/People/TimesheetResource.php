<?php

namespace App\Http\Resources\People;

use App\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property array<string, mixed> $resource */
final class TimesheetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var list<TimeEntry> $entries */
        $entries = $this->resource['entries'];

        return [
            'employee_id' => $this->resource['employee_id'],
            'month' => $this->resource['month'],
            'target_minutes' => $this->resource['target_minutes'],
            'totals' => $this->resource['totals'],
            'warnings' => $this->resource['warnings'],
            'entries' => TimeEntryResource::collection(collect($entries)),
        ];
    }
}
