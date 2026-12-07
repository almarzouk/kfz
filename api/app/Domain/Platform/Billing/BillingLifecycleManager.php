<?php

namespace App\Domain\Platform\Billing;

use App\Domain\Platform\Features\FeatureCache;
use App\Models\Company;
use App\Models\Plan;
use Illuminate\Support\Carbon;

final class BillingLifecycleManager
{
    public function handleStripeEvent(string $type, object $object): void
    {
        match ($type) {
            'checkout.session.completed' => $this->handleCheckoutCompleted($object),
            'invoice.paid' => $this->handleInvoicePaid($object),
            'invoice.payment_failed' => $this->handlePaymentFailed($object),
            'customer.subscription.deleted' => $this->handleSubscriptionDeleted($object),
            default => null,
        };
    }

    public function activateSubscription(
        Company $company,
        Plan $plan,
        string $subscriptionId,
        string $cycle,
    ): void {
        $company->forceFill([
            'plan_id' => $plan->id,
            'billing_status' => BillingStatus::ACTIVE,
            'stripe_subscription_id' => $subscriptionId,
            'billing_cycle' => $cycle,
            'suspended_at' => null,
            'trial_ends_at' => null,
        ])->save();

        app(UsageLimitService::class)->resumeAutomation($company);
        FeatureCache::forget($company);
    }

    public function markPastDue(Company $company): void
    {
        if ($company->billing_status === BillingStatus::SUSPENDED) {
            return;
        }

        $company->forceFill(['billing_status' => BillingStatus::PAST_DUE])->save();
    }

    public function suspend(Company $company): void
    {
        $company->forceFill([
            'billing_status' => BillingStatus::SUSPENDED,
            'suspended_at' => now(),
        ])->save();
    }

    public function cancel(Company $company): void
    {
        $company->forceFill([
            'billing_status' => BillingStatus::CANCELLED,
            'stripe_subscription_id' => null,
        ])->save();
    }

    public function expireTrial(Company $company): void
    {
        if ($company->billing_status !== BillingStatus::TRIALING) {
            return;
        }

        if ($company->trial_ends_at instanceof Carbon && $company->trial_ends_at->isFuture()) {
            return;
        }

        if (is_string($company->stripe_subscription_id) && $company->stripe_subscription_id !== '') {
            return;
        }

        $this->suspend($company);
    }

    private function handleCheckoutCompleted(object $object): void
    {
        $company = $this->resolveCompanyFromObject($object);

        if ($company === null) {
            return;
        }

        $metadata = $this->objectArray($object->metadata ?? null);
        $planKey = (string) ($metadata['plan_key'] ?? '');
        $cycle = (string) ($metadata['billing_cycle'] ?? 'monthly');
        $subscriptionId = (string) ($object->subscription ?? '');

        $plan = Plan::query()->where('key', $planKey)->first();

        if ($plan === null || $subscriptionId === '') {
            return;
        }

        $this->activateSubscription($company, $plan, $subscriptionId, $cycle);
    }

    private function handleInvoicePaid(object $object): void
    {
        $company = $this->resolveCompanyByStripeCustomer((string) ($object->customer ?? ''));

        if ($company === null) {
            return;
        }

        $company->forceFill([
            'billing_status' => BillingStatus::ACTIVE,
            'suspended_at' => null,
        ])->save();
    }

    private function handlePaymentFailed(object $object): void
    {
        $company = $this->resolveCompanyByStripeCustomer((string) ($object->customer ?? ''));

        if ($company === null) {
            return;
        }

        $this->markPastDue($company);
    }

    private function handleSubscriptionDeleted(object $object): void
    {
        $company = $this->resolveCompanyByStripeCustomer((string) ($object->customer ?? ''));

        if ($company === null) {
            return;
        }

        $this->cancel($company);
    }

    private function resolveCompanyFromObject(object $object): ?Company
    {
        $reference = (string) ($object->client_reference_id ?? '');
        $metadata = $this->objectArray($object->metadata ?? null);
        $companyId = (string) ($metadata['company_id'] ?? $reference);

        if ($companyId === '') {
            return $this->resolveCompanyByStripeCustomer((string) ($object->customer ?? ''));
        }

        return Company::query()->find($companyId);
    }

    private function resolveCompanyByStripeCustomer(string $customerId): ?Company
    {
        if ($customerId === '') {
            return null;
        }

        return Company::query()->where('stripe_id', $customerId)->first();
    }

    /** @return array<string, mixed> */
    private function objectArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_object($value)) {
            return (array) $value;
        }

        return [];
    }
}
