<?php

namespace App\Http\Resources\Vehicles;

use App\Models\VehicleOwnershipTransfer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin VehicleOwnershipTransfer */
class VehicleOwnershipTransferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'from_customer_id' => $this->from_customer_id,
            'to_customer_id' => $this->to_customer_id,
            'transferred_by' => $this->transferred_by,
            'transferred_at' => $this->transferred_at->toIso8601String(),
            'notes' => $this->notes,
        ];
    }
}
