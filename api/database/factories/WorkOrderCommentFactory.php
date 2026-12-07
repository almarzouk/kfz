<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderComment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkOrderComment> */
class WorkOrderCommentFactory extends Factory
{
    protected $model = WorkOrderComment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'work_order_id' => WorkOrder::factory(),
            'body' => fake()->sentence(),
            'author_id' => User::factory(),
            'created_at' => now(),
        ];
    }
}
