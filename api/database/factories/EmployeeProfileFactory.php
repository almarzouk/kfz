<?php

namespace Database\Factories;

use App\Models\EmployeeProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeProfile>
 */
class EmployeeProfileFactory extends Factory
{
    protected $model = EmployeeProfile::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'employment_start' => now()->subYears(2)->toDateString(),
            'weekly_hours' => 40,
            'hourly_cost_cents' => 2800,
            'hourly_bill_cents' => 6500,
            'color' => $this->faker->randomElement(['#4c4ee0', '#0ea5e9', '#10b981', '#f59e0b']),
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }
}
