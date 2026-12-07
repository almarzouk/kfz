<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Platform\Admin\WorkshopAdministration;
use App\Domain\Platform\Billing\BillingStatus;
use App\Domain\Platform\Features\FeatureCatalog;
use App\Domain\Platform\Features\FeatureResolver;
use App\Exceptions\FeatureDisabledException;
use App\Http\Controllers\Admin\Concerns\PresentsAdminData;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Support\Platform\PlatformQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WorkshopController extends Controller
{
    use PresentsAdminData;

    public function __construct(private PlatformQuery $platform) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([...BillingStatus::all(), 'suspended'])],
            'plan' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $paginator = $this->platform->read(function () use ($validated) {
            $query = Company::query()
                ->with('plan')
                ->withCount(['users' => fn (Builder $q) => $q->withoutGlobalScope('company')])
                ->orderByDesc('created_at');

            $search = trim((string) ($validated['search'] ?? ''));
            if ($search !== '') {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(slug) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(email, \'\')) like ?', [$like]));
            }

            $status = $validated['status'] ?? null;
            if ($status === BillingStatus::SUSPENDED) {
                $query->where(fn (Builder $q) => $q->where('billing_status', BillingStatus::SUSPENDED)->orWhereNotNull('suspended_at'));
            } elseif ($status !== null) {
                $query->where('billing_status', $status)->whereNull('suspended_at');
            }

            if (! empty($validated['plan'])) {
                $query->whereHas('plan', fn (Builder $q) => $q->where('key', $validated['plan']));
            }

            return $query->paginate((int) ($validated['per_page'] ?? 25));
        });

        return response()->json([
            'data' => collect($paginator->items())->map(fn (Company $company): array => $this->companySummary($company))->all(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    public function show(string $company, FeatureResolver $features): JsonResponse
    {
        $data = $this->platform->read(function () use ($company, $features): array {
            $model = $this->findCompany($company);
            $model->loadCount(['users' => fn (Builder $q) => $q->withoutGlobalScope('company')]);

            $users = User::withoutCompanyScope()
                ->where('company_id', $model->id)
                ->orderBy('name')
                ->get();
            $roles = $this->rolesFor($users->pluck('id')->all());

            return $this->companySummary($model) + [
                'legal_name' => $model->legal_name,
                'phone' => $model->phone,
                'address' => $model->address,
                'billing_cycle' => $model->billing_cycle,
                'trial_ends_at' => $model->trial_ends_at?->toIso8601String(),
                'onboarded_at' => $model->onboarded_at?->toIso8601String(),
                'has_stripe_subscription' => is_string($model->stripe_subscription_id) && $model->stripe_subscription_id !== '',
                'counts' => [
                    'users' => (int) $model->getAttribute('users_count'),
                    'customers' => Customer::withoutCompanyScope()->where('company_id', $model->id)->count(),
                    'vehicles' => Vehicle::withoutCompanyScope()->where('company_id', $model->id)->count(),
                    'work_orders' => WorkOrder::withoutCompanyScope()->where('company_id', $model->id)->count(),
                    'invoices' => BillingDocument::withoutCompanyScope()
                        ->where('company_id', $model->id)
                        ->where('type', BillingDocumentType::Invoice->value)
                        ->count(),
                ],
                'users' => $users->map(fn (User $user): array => $this->userSummary($user, $roles[$user->id] ?? [], $model))->all(),
                'features' => $features->inspectAll($model),
                'recent_audit' => AuditLog::query()
                    ->where('company_id', $model->id)
                    ->orderByDesc('created_at')
                    ->limit(10)
                    ->get()
                    ->map(fn (AuditLog $log): array => $this->auditEntry($log))
                    ->all(),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function suspend(Request $request, string $company, WorkshopAdministration $admin): JsonResponse
    {
        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $model = $this->platform->read(fn (): Company => $this->findCompany($company));

        $admin->suspend($model, $validated['reason'] ?? null);

        return $this->show($company, app(FeatureResolver::class));
    }

    public function reactivate(string $company, WorkshopAdministration $admin): JsonResponse
    {
        $model = $this->platform->read(fn (): Company => $this->findCompany($company));

        $admin->reactivate($model);

        return $this->show($company, app(FeatureResolver::class));
    }

    public function changePlan(Request $request, string $company, WorkshopAdministration $admin): JsonResponse
    {
        $validated = $request->validate([
            'plan_key' => ['required', 'string', Rule::exists('plans', 'key')],
        ]);

        $model = $this->platform->read(fn (): Company => $this->findCompany($company));
        $plan = Plan::query()->where('key', $validated['plan_key'])->firstOrFail();

        $admin->changePlan($model, $plan);

        return $this->show($company, app(FeatureResolver::class));
    }

    public function setFeature(Request $request, string $company, string $feature, WorkshopAdministration $admin): JsonResponse
    {
        abort_unless(in_array($feature, FeatureCatalog::keys(), true), 404);

        $request->validate(['enabled' => ['present', 'nullable', 'boolean']]);
        $enabled = $request->input('enabled');

        $model = $this->platform->read(fn (): Company => $this->findCompany($company));

        try {
            $admin->setFeatureOverride($model, $feature, $enabled === null ? null : (bool) $enabled);
        } catch (FeatureDisabledException) {
            return response()->json([
                'message' => 'Dieses Feature ist im Tarif der Werkstatt nicht enthalten oder global deaktiviert.',
                'errors' => ['enabled' => ['Feature kann für diesen Tarif nicht aktiviert werden.']],
            ], 422);
        }

        return $this->show($company, app(FeatureResolver::class));
    }

    private function findCompany(string $id): Company
    {
        return Company::query()->with('plan')->findOrFail($id);
    }
}
