<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\TenantCounter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TenantCounter> */
class TenantCounterFactory extends Factory
{
    protected $model = TenantCounter::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'counter_key' => 'invoice',
            'value' => 0,
        ];
    }
}
