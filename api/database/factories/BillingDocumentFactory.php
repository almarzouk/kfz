<?php

namespace Database\Factories;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BillingDocument> */
class BillingDocumentFactory extends Factory
{
    protected $model = BillingDocument::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'type' => BillingDocumentType::Invoice,
            'status' => BillingDocumentStatus::Draft,
            'customer_id' => Customer::factory(),
            'vehicle_id' => Vehicle::factory(),
            'work_order_id' => WorkOrder::factory(),
            'issue_date' => now()->toDateString(),
            'service_date' => now()->toDateString(),
            'totals' => [
                'net_cents' => 0,
                'vat_cents' => 0,
                'gross_cents' => 0,
                'net_by_rate' => [],
                'vat_by_rate' => [],
                'vat_breakdown' => [],
            ],
        ];
    }

    public function quote(): static
    {
        return $this->state(fn (): array => [
            'type' => BillingDocumentType::Quote,
            'valid_until' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function invoice(): static
    {
        return $this->state(fn (): array => [
            'type' => BillingDocumentType::Invoice,
            'due_date' => now()->addDays(14)->toDateString(),
        ]);
    }

    public function finalized(): static
    {
        return $this->state(fn (): array => [
            'status' => BillingDocumentStatus::Finalized,
            'number' => 'RE-'.now()->year.'-'.fake()->unique()->numerify('#####'),
            'finalized_at' => now(),
            'integrity_hash' => hash('sha256', fake()->uuid()),
        ]);
    }
}
