<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plan> */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'price_monthly_cents' => 9900,
            'price_yearly_cents' => 99000,
            'limits' => [
                'users' => 3,
                'automation_sends' => 150,
                'ai_actions' => 0,
                'locations' => 1,
                'storage_gb' => 10,
            ],
            'is_public' => true,
            'sort' => 1,
        ];
    }
}
