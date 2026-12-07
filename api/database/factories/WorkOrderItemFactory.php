<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkOrderItem> */
class WorkOrderItemFactory extends Factory
{
    protected $model = WorkOrderItem::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'work_order_id' => WorkOrder::factory(),
            'position' => 1,
            'type' => WorkOrderItem::TYPE_LABOR,
            'title' => fake()->words(3, true),
            'qty' => 1,
            'unit' => 'Std',
            'unit_price_cents' => 8500,
            'vat_rate' => 19.00,
            'discount_percent' => 0,
            'approval_status' => WorkOrderItem::APPROVAL_NOT_REQUIRED,
        ];
    }
}
