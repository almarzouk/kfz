<?php

namespace Database\Factories;

use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\WorkOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BillingDocumentItem> */
class BillingDocumentItemFactory extends Factory
{
    protected $model = BillingDocumentItem::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'document_id' => BillingDocument::factory(),
            'position' => 1,
            'type' => WorkOrderItem::TYPE_LABOR,
            'title' => fake()->words(3, true),
            'qty' => 1,
            'unit' => 'Std',
            'unit_price_cents' => 8500,
            'vat_rate' => 19.00,
            'discount_percent' => 0,
        ];
    }
}
