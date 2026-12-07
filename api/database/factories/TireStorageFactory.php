<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\TireStorage;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TireStorage> */
class TireStorageFactory extends Factory
{
    protected $model = TireStorage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'vehicle_id' => Vehicle::factory(),
            'season' => TireStorage::SEASON_WINTER,
            'wheels' => [
                ['position' => 'VL', 'tread_mm' => 5.5, 'dot' => '2420', 'rim' => 'alu'],
                ['position' => 'VR', 'tread_mm' => 5.5, 'dot' => '2420', 'rim' => 'alu'],
                ['position' => 'HL', 'tread_mm' => 5.0, 'dot' => '2420', 'rim' => 'alu'],
                ['position' => 'HR', 'tread_mm' => 5.0, 'dot' => '2420', 'rim' => 'alu'],
            ],
            'location_code' => 'R-A1',
            'label_token' => strtolower($this->faker->bothify('??????????????????????')),
            'stored_at' => now()->toDateString(),
        ];
    }
}
