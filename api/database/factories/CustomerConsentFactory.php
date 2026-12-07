<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerConsent> */
class CustomerConsentFactory extends Factory
{
    protected $model = CustomerConsent::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'customer_id' => Customer::factory(),
            'channel' => fake()->randomElement(['email_marketing', 'sms', 'whatsapp', 'phone']),
            'granted' => fake()->boolean(),
            'source' => fake()->randomElement(['manual', 'portal', 'verbal_confirmed', 'import']),
            'proof' => fake()->optional()->sentence(),
            'changed_by_type' => 'user',
            'created_at' => now(),
        ];
    }
}
