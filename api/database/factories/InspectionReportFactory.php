<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use App\Models\InspectionReport;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InspectionReport>
 */
class InspectionReportFactory extends Factory
{
    protected $model = InspectionReport::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'customer_id' => Customer::factory(),
            'vehicle_id' => Vehicle::factory(),
            'performed_by' => User::factory(),
            'status' => InspectionReport::STATUS_DRAFT,
            'mileage_km' => fake()->numberBetween(20_000, 180_000),
            'fuel_level' => fake()->numberBetween(20, 90),
            'warning_lights' => [],
            'damages' => [],
            'checklist' => [
                'tread_fl' => 4.2,
                'tread_fr' => 4.0,
                'tread_rl' => 3.8,
                'tread_rr' => 3.9,
            ],
            'valuables_confirmed' => true,
            'wishes' => 'HU/AU und Ölwechsel',
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => InspectionReport::STATUS_COMPLETED,
            'signed_at' => now(),
            'completed_at' => now(),
        ]);
    }
}
