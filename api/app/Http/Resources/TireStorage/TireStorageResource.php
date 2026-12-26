<?php

namespace App\Http\Resources\TireStorage;

use App\Models\TireStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TireStorage */
final class TireStorageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'vehicle_id' => $this->vehicle_id,
            'season' => $this->season,
            'wheels' => $this->wheels,
            'location_code' => $this->location_code,
            'fee_cents' => $this->fee_cents,
            'label_token' => $this->label_token,
            'stored_at' => $this->stored_at?->toDateString(),
            'retrieved_at' => $this->retrieved_at?->toDateString(),
            'status' => $this->status(),
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle->id,
                'plate' => $this->vehicle->plate,
            ]),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => trim(($this->customer->first_name ?? '').' '.($this->customer->last_name ?? '')) ?: $this->customer?->company_name,
            ]),
        ];
    }
}
