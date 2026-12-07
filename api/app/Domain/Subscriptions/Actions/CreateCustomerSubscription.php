<?php

namespace App\Domain\Subscriptions\Actions;

use App\Domain\Subscriptions\Support\SubscriptionProductSnapshot;
use App\Models\CustomerSubscription;
use App\Models\SubscriptionProduct;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class CreateCustomerSubscription
{
    public function __construct(private readonly SubscriptionProductSnapshot $snapshotBuilder) {}

    /**
     * @param array{
     *     customer_id: string,
     *     vehicle_id?: string|null,
     *     payment?: array<string, mixed>|null,
     *     started_at?: string|null
     * } $payload
     */
    public function execute(SubscriptionProduct $product, array $payload): CustomerSubscription
    {
        return DB::transaction(function () use ($product, $payload): CustomerSubscription {
            $startedAt = isset($payload['started_at'])
                ? Carbon::parse($payload['started_at'])
                : now();

            $period = $this->snapshotBuilder->initialPeriod($product, $startedAt);

            return CustomerSubscription::query()->create([
                'customer_id' => $payload['customer_id'],
                'vehicle_id' => $payload['vehicle_id'] ?? null,
                'product_id' => $product->id,
                'product_snapshot' => $this->snapshotBuilder->fromProduct($product),
                'status' => CustomerSubscription::STATUS_ACTIVE,
                'started_at' => $startedAt->toDateString(),
                'current_period_start' => $period['start']->toDateString(),
                'current_period_end' => $period['end']->toDateString(),
                'payment' => $payload['payment'] ?? null,
            ]);
        });
    }
}
