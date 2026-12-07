<?php

namespace App\Http\Resources\Subscriptions;

use App\Models\CustomerSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CustomerSubscription */
final class CustomerSubscriptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'started_at' => $this->started_at?->toDateString(),
            'current_period_start' => $this->current_period_start?->toDateString(),
            'current_period_end' => $this->current_period_end?->toDateString(),
            'cancel_at' => $this->cancel_at?->toDateString(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'product_snapshot' => $this->product_snapshot,
            'vehicle' => $this->whenLoaded('vehicle', fn () => $this->vehicle ? [
                'id' => $this->vehicle->id,
                'plate' => $this->vehicle->plate,
            ] : null),
        ];
    }
}
