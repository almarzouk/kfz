<?php

namespace App\Domain\Platform\Billing;

use App\Models\Company;
use App\Models\Plan;

final class FakeStripeBillingGateway implements StripeBillingGateway
{
    /** @var list<array<string, mixed>> */
    public array $events = [];

    public function ensureCustomer(Company $company): string
    {
        if (! is_string($company->stripe_id) || $company->stripe_id === '') {
            $company->forceFill(['stripe_id' => 'cus_fake_'.substr($company->id, 0, 8)])->save();
        }

        return (string) $company->stripe_id;
    }

    public function createCheckoutSession(Company $company, Plan $plan, string $cycle): array
    {
        $this->ensureCustomer($company);

        return [
            'url' => 'https://checkout.stripe.test/session/fake',
            'session_id' => 'cs_test_fake',
        ];
    }

    public function createPortalSession(Company $company): array
    {
        $this->ensureCustomer($company);

        return ['url' => 'https://billing.stripe.test/portal/fake'];
    }

    public function handleWebhook(string $rawPayload, ?string $signature): void
    {
        /** @var array<string, mixed> $payload */
        $payload = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);
        $this->events[] = $payload;

        $type = (string) ($payload['type'] ?? '');
        $object = $payload['data']['object'] ?? [];

        if (! is_array($object)) {
            return;
        }

        app(BillingLifecycleManager::class)->handleStripeEvent($type, (object) $object);
    }

    public function simulateCheckoutCompleted(Company $company, Plan $plan, string $cycle = 'monthly'): void
    {
        $this->handleWebhook(json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'client_reference_id' => $company->id,
                    'subscription' => 'sub_fake_'.substr($company->id, 0, 8),
                    'metadata' => [
                        'company_id' => $company->id,
                        'plan_key' => $plan->key,
                        'billing_cycle' => $cycle,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR), null);
    }

    public function simulateInvoicePaid(Company $company): void
    {
        $this->handleWebhook(json_encode([
            'type' => 'invoice.paid',
            'data' => [
                'object' => [
                    'customer' => $company->stripe_id,
                    'subscription' => $company->stripe_subscription_id,
                ],
            ],
        ], JSON_THROW_ON_ERROR), null);
    }

    public function simulatePaymentFailed(Company $company): void
    {
        $this->handleWebhook(json_encode([
            'type' => 'invoice.payment_failed',
            'data' => [
                'object' => [
                    'customer' => $company->stripe_id,
                    'subscription' => $company->stripe_subscription_id,
                ],
            ],
        ], JSON_THROW_ON_ERROR), null);
    }
}
