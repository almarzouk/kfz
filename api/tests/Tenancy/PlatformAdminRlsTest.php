<?php

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\User;
use App\Support\Platform\PlatformQuery;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/*
 * Postgres-only: runs as the non-BYPASSRLS application role and proves that
 * platform-admin cross-tenant reads/writes work only through PlatformQuery's
 * explicit bypass window, which is closed again afterwards.
 */

test('platform admin cross-tenant reads work as the app role', function () {
    ['companyA' => $companyA, 'companyB' => $companyB, 'userA' => $userA, 'userB' => $userB] = createTenantPair();

    withTenant($companyA, fn () => Customer::factory()->count(2)->create(['company_id' => $companyA->id]));
    withTenant($companyB, fn () => Customer::factory()->create(['company_id' => $companyB->id]));

    $admin = PlatformAdmin::factory()->create();

    asAppRole(function () use ($admin, $companyA, $userA, $userB): void {
        $this->actingAs($admin, 'platform');

        $users = $this->getJson('/api/v1/admin/users')->assertOk()->json('data');
        expect(collect($users)->pluck('id')->sort()->values()->all())
            ->toBe(collect([$userA->id, $userB->id])->sort()->values()->all());

        $this->getJson("/api/v1/admin/workshops/{$companyA->id}")
            ->assertOk()
            ->assertJsonPath('data.counts.customers', 2)
            ->assertJsonPath('data.counts.users', 1);

        $this->getJson('/api/v1/admin/overview')
            ->assertOk()
            ->assertJsonPath('data.users.total', 2);

        // The bypass window is closed again after each request.
        expect(DB::table('users')->count())->toBe(0)
            ->and(DB::table('customers')->count())->toBe(0);
    });
});

test('platform admin lock works as the app role and is audited', function () {
    ['companyB' => $companyB, 'userB' => $userB] = createTenantPair();
    $userB->forceFill(['password' => Hash::make('Rls-Passw0rd-Test')])->save();
    $admin = PlatformAdmin::factory()->create();

    asAppRole(function () use ($admin, $userB, $companyB): void {
        $this->actingAs($admin, 'platform')
            ->postJson("/api/v1/admin/users/{$userB->id}/lock")
            ->assertOk()
            ->assertJsonPath('data.is_locked', true);

        expect(AuditLog::query()->where('action', 'platform.user.locked')->where('company_id', $companyB->id)->exists())
            ->toBeTrue();
    });

    expect(User::withoutCompanyScope()->findOrFail($userB->id)->isDisabled())->toBeTrue();
});

test('platform query refuses to open the bypass without a platform admin', function () {
    ['userA' => $userA] = createTenantPair();

    asAppRole(function () use ($userA): void {
        $this->actingAs($userA);

        expect(fn () => app(PlatformQuery::class)->read(fn () => DB::table('users')->count()))
            ->toThrow(AuthenticationException::class);

        expect(DB::table('users')->count())->toBe(0);
    });
});
