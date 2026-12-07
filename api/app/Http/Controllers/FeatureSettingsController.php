<?php

namespace App\Http\Controllers;

use App\Domain\Platform\Features\FeatureCatalog;
use App\Domain\Platform\Features\FeatureResolver;
use App\Models\Company;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeatureSettingsController extends Controller
{
    public function __construct(
        private readonly FeatureResolver $featureResolver,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('settings.manage');

        $company = $this->company($request);

        return response()->json([
            'data' => $this->payload($company),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->authorize('settings.manage');

        $validated = $request->validate([
            'feature' => ['required', 'string', Rule::in(FeatureCatalog::keys())],
            'enabled' => ['present', 'nullable', 'boolean'],
        ]);

        $company = $this->company($request);
        $feature = (string) $validated['feature'];
        $enabled = $validated['enabled'];
        $before = $this->featureResolver->resolve($company, $feature);

        $this->featureResolver->setTenantOverride($company, $feature, $enabled);

        $after = $this->featureResolver->resolve($company, $feature);

        $this->auditLogger->log(
            'feature.override',
            $company,
            [
                'before' => ['feature' => $feature, 'enabled' => $before],
                'after' => ['feature' => $feature, 'enabled' => $after, 'override' => $enabled],
            ],
            $company->id,
        );

        return response()->json([
            'data' => $this->payload($company),
        ]);
    }

    /** @return array{plan_key: string|null, features: list<array<string, mixed>>} */
    private function payload(Company $company): array
    {
        return [
            'plan_key' => $company->plan?->key,
            'features' => $this->featureResolver->inspectAll($company),
        ];
    }

    private function company(Request $request): Company
    {
        $user = $this->staffUser($request);
        $user->loadMissing('company.plan');
        $company = $user->company;
        abort_if($company === null, 403);

        return $company;
    }
}
