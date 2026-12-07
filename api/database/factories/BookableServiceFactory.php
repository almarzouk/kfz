<?php

namespace Database\Factories;

use App\Models\BookableService;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BookableService> */
class BookableServiceFactory extends Factory
{
    protected $model = BookableService::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => 'Inspektion',
            'service_type' => 'inspection',
            'duration_minutes' => 60,
            'buffer_minutes' => 15,
            'lead_time_hours' => 24,
            'resource_kind' => 'lift',
            'active' => true,
            'sort' => 0,
        ];
    }
}
