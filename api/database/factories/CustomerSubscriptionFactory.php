<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerSubscription;
use App\Models\SubscriptionProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerSubscription> */
class CustomerSubscriptionFactory extends Factory
{
    protected $model = CustomerSubscription::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'product_id' => SubscriptionProduct::factory(),
            'product_snapshot' => [
                'name' => 'Ölwechsel-Abo',
                'price_cents' => 1900,
                'interval' => 'monthly',
                'entitlements' => [['service_type' => 'oil_change', 'qty' => 1]],
                'cancellation_notice_days' => 30,
            ],
            'status' => CustomerSubscription::STATUS_ACTIVE,
            'started_at' => now()->toDateString(),
            'current_period_start' => now()->startOfMonth()->toDateString(),
            'current_period_end' => now()->endOfMonth()->toDateString(),
            'payment' => ['iban' => 'DE89370400440532013000', 'mandate_ref' => 'MND-001'],
        ];
    }
}
