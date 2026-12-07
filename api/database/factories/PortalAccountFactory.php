<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use App\Models\PortalAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PortalAccount> */
class PortalAccountFactory extends Factory
{
    protected $model = PortalAccount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'customer_id' => Customer::factory(),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
        ];
    }
}
