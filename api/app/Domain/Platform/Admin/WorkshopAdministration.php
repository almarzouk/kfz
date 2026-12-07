<?php

namespace App\Domain\Platform\Admin;

use App\Domain\Platform\Billing\BillingLifecycleManager;
use App\Domain\Platform\Billing\BillingStatus;
use App\Domain\Platform\Features\FeatureCache;
use App\Domain\Platform\Features\FeatureResolver;
use App\Exceptions\FeatureDisabledException;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Support\Platform\PlatformQuery;

/**
 * Platform-admin actions on workshops and their users. Every action runs
 * through PlatformQuery::mutate(), so it is audited.
 */
final class WorkshopAdministration
{
    public function __construct(
        private PlatformQuery $platform,
        private BillingLifecycleManager $billing,
        private FeatureResolver $features,
    ) {}

    /**
     * Suspended workshops are rejected at login (LoginController) and on every
     * staff API request (EnsureTenantNotSuspended) and portal request.
     */
    public function suspend(Company $company, ?string $reason): void
    {
        $this->platform->mutate('platform.workshop.suspended', $company, $company->id, function () use ($company, $reason): array {
            $before = $this->statusSnapshot($company);
            $this->billing->suspend($company);

            return [
                'before' => $before,
                'after' => $this->statusSnapshot($company->refresh()) + ['reason' => $reason],
            ];
        });
    }

    public function reactivate(Company $company): void
    {
        $this->platform->mutate('platform.workshop.reactivated', $company, $company->id, function () use ($company): array {
            $before = $this->statusSnapshot($company);
            $trialRunning = $company->trial_ends_at !== null && $company->trial_ends_at->isFuture();

            $company->forceFill([
                'billing_status' => $trialRunning ? BillingStatus::TRIALING : BillingStatus::ACTIVE,
                'suspended_at' => null,
            ])->save();

            return ['before' => $before, 'after' => $this->statusSnapshot($company->refresh())];
        });
    }

    public function changePlan(Company $company, Plan $plan): void
    {
        $this->platform->mutate('platform.workshop.plan_changed', $company, $company->id, function () use ($company, $plan): array {
            $company->loadMissing('plan');
            $before = ['plan' => $company->plan?->key];

            $company->forceFill(['plan_id' => $plan->id])->save();
            FeatureCache::forget($company);

            return ['before' => $before, 'after' => ['plan' => $plan->key]];
        });
    }

    /** @throws FeatureDisabledException when the plan does not allow enabling it */
    public function setFeatureOverride(Company $company, string $feature, ?bool $enabled): void
    {
        $this->platform->mutate('platform.workshop.feature_override_changed', $company, $company->id, function () use ($company, $feature, $enabled): array {
            $before = $this->features->resolveAllUncached($company)[$feature] ?? null;

            $this->features->setTenantOverride($company, $feature, $enabled);

            return [
                'before' => ['feature' => $feature, 'enabled' => $before],
                'after' => [
                    'feature' => $feature,
                    'override' => $enabled,
                    'enabled' => $this->features->resolveAllUncached($company)[$feature] ?? null,
                ],
            ];
        });
    }

    public function lockUser(User $user): void
    {
        $this->platform->mutate('platform.user.locked', $user, $user->company_id, function () use ($user): array {
            $before = $user->disabled_at?->toIso8601String();
            $user->forceFill(['disabled_at' => now()])->save();

            return ['before' => ['disabled_at' => $before], 'after' => ['disabled_at' => $user->disabled_at?->toIso8601String()]];
        });
    }

    public function unlockUser(User $user): void
    {
        $this->platform->mutate('platform.user.unlocked', $user, $user->company_id, function () use ($user): array {
            $before = $user->disabled_at?->toIso8601String();
            $user->forceFill(['disabled_at' => null])->save();

            return ['before' => ['disabled_at' => $before], 'after' => ['disabled_at' => null]];
        });
    }

    /** @return array<string, mixed> */
    private function statusSnapshot(Company $company): array
    {
        return [
            'billing_status' => $company->billing_status,
            'suspended_at' => $company->suspended_at?->toIso8601String(),
        ];
    }
}
