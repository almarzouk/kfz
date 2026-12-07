<?php

namespace App\Http\Controllers;

use App\Domain\People\States\TimeEntryKind;
use App\Domain\Platform\Billing\UsageLimitService;
use App\Domain\Platform\Features\FeatureResolver;
use App\Domain\Platform\Features\PlanFeatureMatrix;
use App\Models\Company;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Platform\OnboardingChecklist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('company');
        $company = $user->company;
        assert($company !== null);
        $company->loadMissing('plan');
        $usageLimits = app(UsageLimitService::class);

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'locale' => $user->locale,
                    'is_demo' => (bool) $user->is_demo,
                ],
                'company' => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'slug' => $company->slug,
                    'billing_status' => $company->billing_status,
                    'trial_ends_at' => $company->trial_ends_at?->toIso8601String(),
                ],
                'permissions' => $this->resolvePermissions($user),
                'features' => $this->resolveFeatures($company),
                'limits' => $this->resolveLimits($company),
                'usage' => $usageLimits->snapshot($company),
                'billing' => [
                    'past_due' => $company->isPastDue(),
                    'automation_paused' => $usageLimits->isAutomationPaused($company),
                    'notifications' => $usageLimits->pendingNotifications($company),
                ],
                'onboarding' => OnboardingChecklist::summaryForCompany($company),
                'running_timer' => $this->resolveRunningTimer($user),
            ],
        ]);
    }

    /** @return array<string, mixed>|null */
    private function resolveRunningTimer(User $user): ?array
    {
        $employee = EmployeeProfile::query()
            ->where('user_id', $user->id)
            ->first();

        if ($employee === null) {
            return null;
        }

        $running = TimeEntry::query()
            ->with('workOrder')
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Work)
            ->whereNull('ended_at')
            ->first();

        if ($running === null) {
            return null;
        }

        return [
            'id' => $running->id,
            'started_at' => $running->started_at->toIso8601String(),
            'work_order_id' => $running->work_order_id,
            'work_order_number' => $running->workOrder?->number,
        ];
    }

    /** @return list<string> */
    private function resolvePermissions(User $user): array
    {
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($user->company_id);

        $permissions = $user->getAllPermissions()
            ->pluck('name')
            ->map(fn (mixed $name): string => (string) $name)
            ->sort()
            ->values()
            ->all();

        return array_values($permissions);
    }

    /** @return array<string, bool> */
    private function resolveFeatures(Company $company): array
    {
        return app(FeatureResolver::class)->resolveAll($company);
    }

    /** @return array<string, int|null> */
    private function resolveLimits(Company $company): array
    {
        $planLimits = is_array($company->plan?->limits)
            ? $company->plan->limits
            : PlanFeatureMatrix::limitsByPlanKey()['starter'];

        $override = is_array($company->getAttribute('limits_override'))
            ? $company->getAttribute('limits_override')
            : [];

        return array_merge($planLimits, $override);
    }
}
