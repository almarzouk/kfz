<?php

namespace App\Domain\Subscriptions\Support;

use App\Models\CustomerSubscription;
use App\Models\SubscriptionProduct;
use Illuminate\Support\Carbon;

final class SubscriptionProductSnapshot
{
    /** @return array<string, mixed> */
    public function fromProduct(SubscriptionProduct $product): array
    {
        return [
            'product_id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price_cents' => $product->price_cents,
            'interval' => $product->interval,
            'entitlements' => $product->entitlements,
            'terms' => $product->terms,
            'cancellation_notice_days' => $product->cancellation_notice_days,
            'snapshotted_at' => now()->toIso8601String(),
        ];
    }

    /** @return array{start: Carbon, end: Carbon} */
    public function initialPeriod(SubscriptionProduct $product, Carbon $startedAt): array
    {
        $start = $startedAt->copy()->startOfDay();
        $end = $product->interval === 'yearly'
            ? $start->copy()->addYear()->subDay()
            : $start->copy()->addMonth()->subDay();

        return ['start' => $start, 'end' => $end];
    }

    /** @return array{start: Carbon, end: Carbon} */
    public function nextPeriod(CustomerSubscription $subscription): array
    {
        $start = $subscription->current_period_end?->copy()->addDay()->startOfDay() ?? now()->startOfDay();
        $interval = (string) ($subscription->product_snapshot['interval'] ?? 'monthly');
        $end = $interval === 'yearly'
            ? $start->copy()->addYear()->subDay()
            : $start->copy()->addMonth()->subDay();

        return ['start' => $start, 'end' => $end];
    }
}
