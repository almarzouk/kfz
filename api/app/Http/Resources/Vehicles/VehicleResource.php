<?php

namespace App\Http\Resources\Vehicles;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Vehicles\Support\HuDueDateFormatter;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vehicle */
class VehicleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer_display_name' => $this->whenLoaded(
                'customer',
                fn (): ?string => $this->customer ? CustomerDisplayName::for($this->customer) : null,
            ),
            'plate' => $this->plate,
            'vin' => $this->vin,
            'hsn' => $this->hsn,
            'tsn' => $this->tsn,
            'brand' => $this->brand,
            'model' => $this->model,
            'variant' => $this->variant,
            'first_registration' => $this->first_registration?->toDateString(),
            'fuel_type' => $this->fuel_type,
            'engine_code' => $this->engine_code,
            'power_kw' => $this->power_kw,
            'transmission' => $this->transmission,
            'color' => $this->color,
            'next_hu_at' => $this->next_hu_at?->toDateString(),
            'hu_due' => app(HuDueDateFormatter::class)->format($this->next_hu_at),
            'tire_size_front' => $this->tire_size_front,
            'tire_size_rear' => $this->tire_size_rear,
            'oil_spec' => $this->oil_spec,
            'battery_installed_at' => $this->battery_installed_at?->toDateString(),
            'notes' => $this->notes,
            'status' => $this->status,
            'latest_mileage_km' => $this->when(
                $this->relationLoaded('mileageLogs'),
                fn () => $this->mileageLogs->first()?->km,
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
