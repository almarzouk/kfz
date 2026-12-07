<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $type = fake()->randomElement(['private', 'business']);

        return [
            'company_id' => Company::factory(),
            'type' => $type,
            'salutation' => $type === 'private' ? fake()->randomElement(['Herr', 'Frau', null]) : null,
            'first_name' => $type === 'private' ? fake()->firstName() : null,
            'last_name' => $type === 'private' ? fake()->lastName() : null,
            'company_name' => $type === 'business' ? fake()->company() : null,
            'contact_person' => $type === 'business' ? fake()->name() : null,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('0### #######'),
            'mobile' => fake()->optional()->numerify('01## #######'),
            'address' => [
                'street' => fake()->streetAddress(),
                'postal_code' => fake()->postcode(),
                'city' => fake()->city(),
            ],
            'preferred_channel' => fake()->randomElement(['email', 'phone', 'sms', null]),
            'tags' => [],
            'notes' => fake()->optional()->sentence(),
            'source' => fake()->randomElement(['manual', 'import', 'portal', null]),
        ];
    }

    public function business(): static
    {
        return $this->state(fn (): array => [
            'type' => 'business',
            'salutation' => null,
            'first_name' => null,
            'last_name' => null,
            'company_name' => fake()->company(),
            'contact_person' => fake()->name(),
        ]);
    }

    public function private(): static
    {
        return $this->state(fn (): array => [
            'type' => 'private',
            'salutation' => fake()->randomElement(['Herr', 'Frau']),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'company_name' => null,
            'contact_person' => null,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'archived_at' => now(),
        ]);
    }
}
