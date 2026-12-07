<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vehicle> */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'customer_id' => Customer::factory(),
            'plate' => strtoupper(fake()->bothify('??-?? ####')),
            'vin' => fake()->optional()->bothify('?????????????????'),
            'brand' => fake()->randomElement(['VW', 'BMW', 'Mercedes', 'Audi', 'Opel']),
            'model' => fake()->word(),
            'status' => 'active',
        ];
    }
}
