<?php

namespace App\Domain\Platform\Billing;

use App\Models\Company;
use App\Models\Plan;

interface StripeBillingGateway
{
    public function ensureCustomer(Company $company): string;

    /** @return array{url: string, session_id: string} */
    public function createCheckoutSession(Company $company, Plan $plan, string $cycle): array;

    /** @return array{url: string} */
    public function createPortalSession(Company $company): array;

    public function handleWebhook(string $rawPayload, ?string $signature): void;
}
