<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Platform\Billing\BillingStatus;
use App\Domain\Platform\Features\FeatureCatalog;
use App\Http\Controllers\Admin\Concerns\PresentsAdminData;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Support\Platform\PlatformQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** SaaS plans and the workshops' subscriptions to them. */
class PlanController extends Controller
{
    use PresentsAdminData;

    public function __construct(private PlatformQuery $platform) {}

    public function index(): JsonResponse
    {
        $data = $this->platform->read(function (): array {
            $counts = Company::query()
                ->selectRaw('plan_id, count(*) as aggregate')
                ->groupBy('plan_id')
                ->pluck('aggregate', 'plan_id');

            $definitions = FeatureCatalog::definitions();

            return Plan::query()->with('planFeatures')->orderBy('sort')->get()
                ->map(fn (Plan $plan): array => [
                    'id' => $plan->id,
                    'key' => $plan->key,
                    'name' => $plan->name,
                    'price_monthly_cents' => (int) $plan->price_monthly_cents,
                    'price_yearly_cents' => $plan->price_yearly_cents !== null ? (int) $plan->price_yearly_cents : null,
                    'is_public' => (bool) $plan->is_public,
                    'limits' => $plan->limits,
                    'workshops_count' => (int) ($counts[$plan->id] ?? 0),
                    'features' => $plan->planFeatures
                        ->sortBy(fn (PlanFeature $feature): int => (int) array_search($feature->feature, array_keys($definitions), true))
                        ->map(fn (PlanFeature $feature): array => [
                            'key' => $feature->feature,
                            'label' => $definitions[$feature->feature]['label'] ?? $feature->feature,
                            'enabled' => (bool) $feature->enabled,
                        ])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all();
        });

        return response()->json(['data' => $data]);
    }

    public function subscriptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'plan' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(BillingStatus::all())],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $paginator = $this->platform->read(function () use ($validated) {
            $query = Company::query()->with('plan')->orderBy('name');

            $search = trim((string) ($validated['search'] ?? ''));
            if ($search !== '') {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(slug) like ?', [$like]));
            }

            if (! empty($validated['plan'])) {
                $query->whereHas('plan', fn (Builder $q) => $q->where('key', $validated['plan']));
            }

            if (! empty($validated['status'])) {
                $query->where('billing_status', $validated['status']);
            }

            return $query->paginate((int) ($validated['per_page'] ?? 25));
        });

        return response()->json([
            'data' => collect($paginator->items())->map(fn (Company $company): array => [
                'company' => ['id' => $company->id, 'name' => $company->name, 'slug' => $company->slug],
                'plan' => $company->plan !== null ? ['key' => $company->plan->key, 'name' => $company->plan->name] : null,
                'billing_status' => $company->billing_status,
                'is_suspended' => $company->isSuspended(),
                'billing_cycle' => $company->billing_cycle,
                'monthly_price_cents' => $this->monthlyPrice($company),
                'trial_ends_at' => $company->trial_ends_at?->toIso8601String(),
                'has_stripe_subscription' => is_string($company->stripe_subscription_id) && $company->stripe_subscription_id !== '',
                'created_at' => $company->created_at?->toIso8601String(),
            ])->all(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    /** Effective monthly price (yearly plans spread over 12 months). */
    private function monthlyPrice(Company $company): ?int
    {
        $plan = $company->plan;

        if ($plan === null) {
            return null;
        }

        if ($company->billing_cycle === 'yearly' && $plan->price_yearly_cents !== null) {
            return (int) round(((int) $plan->price_yearly_cents) / 12);
        }

        return (int) $plan->price_monthly_cents;
    }
}
