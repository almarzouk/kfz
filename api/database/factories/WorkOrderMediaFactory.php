<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkOrderMedia> */
class WorkOrderMediaFactory extends Factory
{
    protected $model = WorkOrderMedia::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'work_order_id' => WorkOrder::factory(),
            'kind' => WorkOrderMedia::KIND_FINDING,
            'caption' => fake()->optional()->sentence(),
            'disk' => 'documents',
            'path' => fake()->uuid().'/finding.jpg',
            'original_filename' => 'finding.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 120_000,
            'share_with_customer' => false,
            'created_at' => now(),
        ];
    }
}
