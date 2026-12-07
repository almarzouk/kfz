<?php

namespace Database\Factories;

use App\Models\StockLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StockLocation> */
class StockLocationFactory extends Factory
{
    protected $model = StockLocation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => 'A'.$this->faker->numberBetween(1, 9),
            'name' => 'Regal '.$this->faker->numberBetween(1, 9),
            'sort' => 0,
        ];
    }
}
