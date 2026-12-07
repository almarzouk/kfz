<?php

use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Support\Authorization\TenantRoleProvisioner;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\DB;

/**
 * @return array{
 *     companyA: Company,
 *     companyB: Company,
 *     userA: User,
 *     userB: User
 * }
 */
function createTenantPair(): array
{
    $companyA = Company::factory()->create(['name' => 'Tenant A']);
    $companyB = Company::factory()->create(['name' => 'Tenant B']);

    $userA = User::factory()->create(['company_id' => $companyA->id]);
    $userB = User::factory()->create(['company_id' => $companyB->id]);

    return compact('companyA', 'companyB', 'userA', 'userB');
}

function seedTenantRoles(Company $company): void
{
    app(TenantRoleProvisioner::class)->seedRolesForCompany($company);
}

function assignTenantRole(User $user, string $roleName): void
{
    app(TenantRoleProvisioner::class)->assignRole($user, $roleName);
}

function assignPlan(Company $company, string $planKey): Company
{
    $plan = Plan::query()->where('key', $planKey)->firstOrFail();
    $company->update(['plan_id' => $plan->id]);

    return $company->refresh();
}

function withTenant(Company $company, callable $callback): mixed
{
    CurrentTenant::set($company->id, $company);
    CurrentTenant::applyDatabaseContext();

    try {
        return $callback();
    } finally {
        CurrentTenant::clearDatabaseContext();
        CurrentTenant::forget();
    }
}

function asAppRole(callable $callback): mixed
{
    if (DB::connection()->getDriverName() !== 'pgsql') {
        test()->markTestSkipped('Postgres only');
    }

    DB::statement('SET ROLE werkstattos_app');

    try {
        return $callback();
    } finally {
        DB::statement('RESET ROLE');
    }
}
