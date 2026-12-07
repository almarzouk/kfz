<?php

namespace Database\Factories;

use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'document_id' => BillingDocument::factory(),
            'method' => Payment::METHOD_UEBERWEISUNG,
            'amount_cents' => 11900,
            'paid_at' => now()->toDateString(),
            'reference' => fake()->optional()->uuid(),
        ];
    }
}
