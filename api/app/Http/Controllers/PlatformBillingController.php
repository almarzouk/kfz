<?php

namespace App\Http\Controllers;

use App\Domain\Platform\Billing\StripeBillingGateway;
use App\Domain\Platform\Billing\UsageLimitService;
use App\Domain\Platform\Features\PlanFeatureMatrix;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlatformBillingController extends Controller
{
    public function show(Request $request, UsageLimitService $usageLimits): JsonResponse
    {
        $company = $this->companyFor($request);
        $company->loadMissing('plan');

        $plansQuery = Plan::query()->where('is_public', true)->orderBy('sort');
        $plans = ($plansQuery->exists() ? $plansQuery : Plan::query()->orderBy('sort'))
            ->get()
            ->map(fn (Plan $plan): array => [
                'key' => $plan->key,
                'name' => $plan->name,
                'price_monthly_cents' => $plan->price_monthly_cents,
                'price_yearly_cents' => $plan->price_yearly_cents,
                'limits' => $plan->limits,
                'features' => PlanFeatureMatrix::byPlanKey()[$plan->key] ?? [],
                'is_current' => $plan->id === $company->plan_id,
            ])
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'billing_status' => $company->billing_status,
                'billing_cycle' => $company->billing_cycle,
                'trial_ends_at' => $company->trial_ends_at?->toIso8601String(),
                'suspended_at' => $company->suspended_at?->toIso8601String(),
                'plan' => $company->plan ? [
                    'key' => $company->plan->key,
                    'name' => $company->plan->name,
                ] : null,
                'usage' => $usageLimits->snapshot($company),
                'notifications' => $usageLimits->pendingNotifications($company),
                'automation_paused' => $usageLimits->isAutomationPaused($company),
                'has_stripe_customer' => is_string($company->stripe_id) && $company->stripe_id !== '',
                'plans' => $plans,
            ],
        ]);
    }

    public function checkout(Request $request, StripeBillingGateway $gateway): JsonResponse
    {
        $validated = $request->validate([
            'plan_key' => ['required', 'string', Rule::exists('plans', 'key')],
            'cycle' => ['required', Rule::in(['monthly', 'yearly'])],
        ]);

        $company = $this->companyFor($request);
        $plan = Plan::query()->where('key', $validated['plan_key'])->firstOrFail();

        $session = $gateway->createCheckoutSession($company, $plan, $validated['cycle']);

        return response()->json(['data' => $session]);
    }

    public function portal(Request $request, StripeBillingGateway $gateway): JsonResponse
    {
        $company = $this->companyFor($request);
        $session = $gateway->createPortalSession($company);

        return response()->json(['data' => $session]);
    }

    private function companyFor(Request $request): Company
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('company');
        $company = $user->company;
        assert($company !== null);

        return $company;
    }
}
