<?php

namespace App\Http\Resources\Scheduling;

use App\Models\BookableService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BookableService */
final class BookableServiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'service_type' => $this->service_type,
            'duration_minutes' => $this->duration_minutes,
            'buffer_minutes' => $this->buffer_minutes,
            'lead_time_hours' => $this->lead_time_hours,
            'price_display_cents' => $this->price_display_cents,
        ];
    }
}
