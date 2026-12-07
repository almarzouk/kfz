<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** JSON shapes shared by the platform-admin controllers. */
trait PresentsAdminData
{
    /** @return array<string, mixed> */
    protected function companySummary(Company $company): array
    {
        $plan = $company->plan;

        return [
            'id' => $company->id,
            'name' => $company->name,
            'slug' => $company->slug,
            'email' => $company->email,
            'billing_status' => $company->billing_status,
            'is_suspended' => $company->isSuspended(),
            'suspended_at' => $company->suspended_at?->toIso8601String(),
            'plan' => $plan !== null ? ['key' => $plan->key, 'name' => $plan->name] : null,
            'users_count' => (int) ($company->getAttribute('users_count') ?? 0),
            'created_at' => $company->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  list<string>  $roles
     * @return array<string, mixed>
     */
    protected function userSummary(User $user, array $roles, ?Company $company): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $roles,
            'is_demo' => (bool) $user->is_demo,
            'is_locked' => $user->isDisabled(),
            'disabled_at' => $user->disabled_at?->toIso8601String(),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
            'company' => $company !== null ? [
                'id' => $company->id,
                'name' => $company->name,
                'is_suspended' => $company->isSuspended(),
            ] : null,
        ];
    }

    /**
     * Role names per user id (Spatie roles are team-scoped by company_id).
     *
     * @param  array<int, string>  $userIds
     * @return array<string, list<string>>
     */
    protected function rolesFor(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass())
            ->whereIn('model_has_roles.model_id', $userIds)
            ->orderBy('roles.name')
            ->get(['model_has_roles.model_id', 'roles.name']);

        $roles = [];
        foreach ($rows as $row) {
            $roles[(string) $row->model_id][] = (string) $row->name;
        }

        return $roles;
    }

    /**
     * @param  array<string, string>  $companyNames
     * @return array<string, mixed>
     */
    protected function auditEntry(AuditLog $log, array $companyNames = []): array
    {
        $companyId = $log->getAttribute('company_id');

        return [
            'id' => $log->getAttribute('id'),
            'created_at' => $log->created_at?->toIso8601String(),
            'action' => $log->getAttribute('action'),
            'actor_type' => $log->getAttribute('actor_type'),
            'actor_id' => $log->getAttribute('actor_id'),
            'company_id' => $companyId,
            'company_name' => is_string($companyId) ? ($companyNames[$companyId] ?? null) : null,
            'subject_type' => $this->shortClass($log->getAttribute('subject_type')),
            'subject_id' => $log->getAttribute('subject_id'),
            'changes' => $log->changes,
            'ip' => $log->getAttribute('ip'),
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array<string, int>
     */
    protected function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    private function shortClass(mixed $class): ?string
    {
        if (! is_string($class) || $class === '') {
            return null;
        }

        $position = strrpos($class, '\\');

        return $position === false ? $class : substr($class, $position + 1);
    }
}
