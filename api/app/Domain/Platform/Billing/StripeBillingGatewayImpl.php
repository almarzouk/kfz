<?php

namespace App\Domain\Platform\Billing;

use App\Models\Company;
use App\Models\Plan;
use Stripe\StripeClient;
use Stripe\Webhook;

final class StripeBillingGatewayImpl implements StripeBillingGateway
{
    private StripeClient $stripe;

    public function __construct()
    {
        $secret = config('billing.stripe.secret');

        if (! is_string($secret) || $secret === '') {
            throw new \RuntimeException('Stripe secret key is not configured.');
        }

        $this->stripe = new StripeClient($secret);
    }

    public function ensureCustomer(Company $company): string
    {
        if (is_string($company->stripe_id) && $company->stripe_id !== '') {
            return $company->stripe_id;
        }

        $customer = $this->stripe->customers->create([
            'name' => $company->name,
            'email' => $company->email,
            'metadata' => [
                'company_id' => $company->id,
            ],
        ]);

        $company->forceFill(['stripe_id' => $customer->id])->save();

        return $customer->id;
    }

    public function createCheckoutSession(Company $company, Plan $plan, string $cycle): array
    {
        $priceId = $this->resolvePriceId($plan, $cycle);
        $customerId = $this->ensureCustomer($company);
        $frontend = rtrim((string) config('billing.frontend_url'), '/');

        $session = $this->stripe->checkout->sessions->create([
            'mode' => 'subscription',
            'customer' => $customerId,
            'line_items' => [
                ['price' => $priceId, 'quantity' => 1],
            ],
            'success_url' => $frontend.'/einstellungen/abrechnung?checkout=success',
            'cancel_url' => $frontend.'/einstellungen/abrechnung?checkout=cancelled',
            'client_reference_id' => $company->id,
            'metadata' => [
                'company_id' => $company->id,
                'plan_key' => $plan->key,
                'billing_cycle' => $cycle,
            ],
            'subscription_data' => [
                'metadata' => [
                    'company_id' => $company->id,
                    'plan_key' => $plan->key,
                ],
            ],
        ]);

        return [
            'url' => (string) $session->url,
            'session_id' => $session->id,
        ];
    }

    public function createPortalSession(Company $company): array
    {
        if (! is_string($company->stripe_id) || $company->stripe_id === '') {
            throw new \RuntimeException('No Stripe customer on file.');
        }

        $frontend = rtrim((string) config('billing.frontend_url'), '/');

        $session = $this->stripe->billingPortal->sessions->create([
            'customer' => $company->stripe_id,
            'return_url' => $frontend.'/einstellungen/abrechnung',
        ]);

        return ['url' => $session->url];
    }

    public function handleWebhook(string $rawPayload, ?string $signature): void
    {
        $secret = config('billing.stripe.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            throw new \RuntimeException('Stripe webhook secret is not configured.');
        }

        $event = Webhook::constructEvent(
            $rawPayload,
            (string) $signature,
            $secret,
        );

        app(BillingLifecycleManager::class)->handleStripeEvent($event->type, $event->data->object);
    }

    private function resolvePriceId(Plan $plan, string $cycle): string
    {
        $configured = config('billing.price_ids.'.$plan->key.'.'.$cycle);

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $column = $cycle === 'yearly' ? 'stripe_price_yearly' : 'stripe_price_monthly';
        $fromPlan = $plan->getAttribute($column);

        if (is_string($fromPlan) && $fromPlan !== '') {
            return $fromPlan;
        }

        throw new \RuntimeException('Stripe price is not configured for '.$plan->key.' ('.$cycle.').');
    }
}
