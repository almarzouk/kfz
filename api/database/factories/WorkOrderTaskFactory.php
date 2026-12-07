<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\WorkOrder;
use App\Models\WorkOrderTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkOrderTask> */
class WorkOrderTaskFactory extends Factory
{
    protected $model = WorkOrderTask::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'work_order_id' => WorkOrder::factory(),
            'title' => fake()->sentence(3),
            'source' => WorkOrderTask::SOURCE_MANUAL,
            'created_at' => now(),
        ];
    }
}
