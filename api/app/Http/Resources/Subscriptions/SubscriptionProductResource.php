<?php

namespace App\Http\Resources\Subscriptions;

use App\Models\SubscriptionProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SubscriptionProduct */
final class SubscriptionProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price_cents' => $this->price_cents,
            'interval' => $this->interval,
            'entitlements' => $this->entitlements,
            'cancellation_notice_days' => $this->cancellation_notice_days,
            'active' => $this->active,
        ];
    }
}
