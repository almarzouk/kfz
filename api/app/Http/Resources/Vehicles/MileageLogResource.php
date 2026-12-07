<?php

namespace App\Http\Resources\Vehicles;

use App\Models\MileageLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MileageLog */
class MileageLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'km' => $this->km,
            'recorded_at' => $this->recorded_at->toIso8601String(),
            'source' => $this->source,
            'recorded_by' => $this->recorded_by,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
