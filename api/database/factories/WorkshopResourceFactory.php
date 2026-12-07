<?php

namespace Database\Factories;

use App\Models\WorkshopResource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkshopResource>
 */
class WorkshopResourceFactory extends Factory
{
    protected $model = WorkshopResource::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Hebebühne '.$this->faker->numberBetween(1, 4),
            'kind' => 'lift',
            'capacity' => 1,
            'active' => true,
            'sort' => $this->faker->numberBetween(0, 10),
        ];
    }
}
