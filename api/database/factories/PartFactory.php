<?php

namespace Database\Factories;

use App\Models\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Part> */
class PartFactory extends Factory
{
    protected $model = Part::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'sku' => strtoupper($this->faker->bothify('??-####')),
            'name' => $this->faker->words(3, true),
            'unit' => 'Stk',
            'purchase_price_cents' => 1500,
            'sale_price_cents' => 3000,
            'min_stock' => 2,
            'target_stock' => 10,
            'is_stocked' => true,
            'active' => true,
        ];
    }
}
