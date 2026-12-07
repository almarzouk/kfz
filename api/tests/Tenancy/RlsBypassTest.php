<?php

use App\Models\Customer;
use App\Models\PortalAccount;
use App\Models\TenantProbe;
use App\Models\User;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/*
 * Postgres-only: these run against a real Postgres (see deploy/vps/README.md),
 * as the non-BYPASSRLS application role, and prove that pre-tenant lookups
 * work through the explicit bypass window while RLS still applies otherwise.
 */

function skipUnlessPostgres(): void
{
    if (DB::connection()->getDriverName() !== 'pgsql') {
        test()->markTestSkipped('Postgres only');
    }
}

test('every tenant isolation policy honours the explicit bypass flag', function () {
    skipUnlessPostgres();

    $policies = DB::select(<<<'SQL'
        SELECT tablename, policyname, qual, with_check
        FROM pg_policies
        WHERE schemaname = 'public'
          AND (policyname = 'tenant_isolation' OR policyname LIKE '%\_tenant_isolation')
    SQL);

    expect($policies)->not->toBeEmpty();

    $missing = [];

    foreach ($policies as $policy) {
        if (! str_contains((string) $policy->qual, 'app.rls_bypass')) {
            $missing[] = "USING of {$policy->policyname} on {$policy->tablename}";
        }

        if (! str_contains((string) $policy->with_check, 'app.rls_bypass')) {
            $missing[] = "WITH CHECK of {$policy->policyname} on {$policy->tablename}";
        }
    }

    expect($missing)->toBe([]);
});

test('rls hides rows unless a tenant or an explicit bypass is set', function () {
    skipUnlessPostgres();

    ['companyA' => $companyA, 'companyB' => $companyB] = createTenantPair();

    withTenant($companyA, fn () => TenantProbe::factory()->count(2)->create(['company_id' => $companyA->id]));
    withTenant($companyB, fn () => TenantProbe::factory()->create(['company_id' => $companyB->id]));

    $counts = asAppRole(function () use ($companyA): array {
        $none = DB::table('tenant_probes')->count();
        $bypassed = CurrentTenant::withoutRls(fn () => DB::table('tenant_probes')->count());
        $afterBypass = DB::table('tenant_probes')->count();

        CurrentTenant::beginPreTenantBypass();
        $preTenant = DB::table('tenant_probes')->count();
        CurrentTenant::set($companyA->id, $companyA);
        CurrentTenant::applyDatabaseContext();
        $scoped = DB::table('tenant_probes')->count();
        CurrentTenant::clearDatabaseContext();
        CurrentTenant::forget();
        CurrentTenant::endPreTenantBypass();
        $afterEnd = DB::table('tenant_probes')->count();

        return compact('none', 'bypassed', 'afterBypass', 'preTenant', 'scoped', 'afterEnd');
    });

    expect($counts)->toBe([
        'none' => 0,
        'bypassed' => 3,
        'afterBypass' => 0,
        'preTenant' => 3,
        'scoped' => 2,
        'afterEnd' => 0,
    ]);
});

test('session user lookup works for the app role while users stay protected by rls', function () {
    skipUnlessPostgres();

    ['userA' => $userA] = createTenantPair();

    [$raw, $viaProvider] = asAppRole(fn (): array => [
        DB::table('users')->where('id', $userA->id)->first(),
        Auth::guard('web')->getProvider()->retrieveById($userA->id),
    ]);

    expect($raw)->toBeNull()
        ->and($viaProvider)->toBeInstanceOf(User::class)
        ->and($viaProvider?->getAuthIdentifier())->toBe($userA->id);
});

test('login and me work when connected as the app role', function () {
    skipUnlessPostgres();

    ['companyA' => $companyA, 'userA' => $userA] = createTenantPair();
    seedTenantRoles($companyA);
    assignTenantRole($userA, 'owner');
    $userA->forceFill(['password' => Hash::make('Rls-Passw0rd-Test')])->save();

    asAppRole(function () use ($userA): void {
        $this->postJson('/api/v1/auth/login', [
            'email' => $userA->email,
            'password' => 'Rls-Passw0rd-Test',
        ])->assertOk();

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $userA->email);
    });
});

test('portal dashboard resolves the customer when connected as the app role', function () {
    skipUnlessPostgres();

    ['companyA' => $companyA] = createTenantPair();

    $account = withTenant($companyA, function () use ($companyA): PortalAccount {
        $customer = Customer::factory()->create(['company_id' => $companyA->id]);

        return PortalAccount::factory()->create([
            'company_id' => $companyA->id,
            'customer_id' => $customer->id,
        ]);
    });

    $account = $account->fresh()->withoutRelations();

    asAppRole(function () use ($account): void {
        $this->actingAs($account, 'portal')
            ->getJson('/api/v1/portal/dashboard')
            ->assertOk();
    });
});
