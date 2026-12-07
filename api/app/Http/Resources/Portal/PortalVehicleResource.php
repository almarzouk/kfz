<?php

namespace App\Http\Resources\Portal;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vehicle */
class PortalVehicleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plate' => $this->plate,
            'brand' => $this->brand,
            'model' => $this->model,
            'variant' => $this->variant,
            'next_hu_at' => $this->next_hu_at?->toDateString(),
            'status' => $this->status,
        ];
    }
}
