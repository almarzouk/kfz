<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\TenantProbe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TenantProbe> */
class TenantProbeFactory extends Factory
{
    protected $model = TenantProbe::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'label' => fake()->words(2, true),
        ];
    }
}
