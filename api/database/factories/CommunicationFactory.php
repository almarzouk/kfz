<?php

namespace Database\Factories;

use App\Models\Communication;
use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Communication> */
class CommunicationFactory extends Factory
{
    protected $model = Communication::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'customer_id' => Customer::factory(),
            'channel' => 'email',
            'direction' => 'outbound',
            'subject' => fake()->sentence(),
            'body_preview' => fake()->paragraph(),
            'status' => 'sent',
            'sent_by_type' => 'user',
        ];
    }
}
