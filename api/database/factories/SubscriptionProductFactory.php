<?php

namespace Database\Factories;

use App\Models\SubscriptionProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubscriptionProduct> */
class SubscriptionProductFactory extends Factory
{
    protected $model = SubscriptionProduct::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Ölwechsel-Abo',
            'description' => '1× Ölwechsel pro Jahr',
            'price_cents' => 1900,
            'interval' => 'monthly',
            'entitlements' => [
                ['service_type' => 'oil_change', 'qty' => 1],
            ],
            'cancellation_notice_days' => 30,
            'active' => true,
        ];
    }
}
