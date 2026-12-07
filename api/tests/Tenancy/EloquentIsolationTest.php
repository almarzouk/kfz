<?php

use App\Models\TenantProbe;
use App\Models\User;
use App\Support\Tenancy\CurrentTenant;
use App\Support\Tenancy\Exceptions\TenantContextMissing;

test('eloquent global scope hides other tenant rows', function () {
    ['companyA' => $companyA, 'companyB' => $companyB] = createTenantPair();

    withTenant($companyA, fn () => TenantProbe::factory()->count(2)->create([
        'company_id' => $companyA->id,
    ]));

    withTenant($companyB, fn () => TenantProbe::factory()->create([
        'company_id' => $companyB->id,
    ]));

    withTenant($companyA, function () {
        expect(TenantProbe::query()->count())->toBe(2);
    });

    withTenant($companyB, function () {
        expect(TenantProbe::query()->count())->toBe(1);
    });
});

test('creating tenant models without context requires explicit company_id', function () {
    expect(fn () => TenantProbe::query()->create(['label' => 'orphan']))
        ->toThrow(TenantContextMissing::class);
});

test('creating tenant models auto-stamps company_id from context', function () {
    ['companyA' => $companyA] = createTenantPair();

    $probe = withTenant($companyA, fn () => TenantProbe::query()->create([
        'label' => 'scoped',
    ]));

    expect($probe->company_id)->toBe($companyA->id);
});

test('withoutCompanyScope can read across tenants in controlled paths', function () {
    ['companyA' => $companyA, 'companyB' => $companyB] = createTenantPair();

    withTenant($companyA, fn () => TenantProbe::factory()->create([
        'company_id' => $companyA->id,
        'label' => 'A',
    ]));

    withTenant($companyB, fn () => TenantProbe::factory()->create([
        'company_id' => $companyB->id,
        'label' => 'B',
    ]));

    expect(TenantProbe::withoutCompanyScope()->count())->toBe(2);
});

test('tenant probe route returns 404 for cross-tenant access', function () {
    ['companyA' => $companyA, 'userB' => $userB] = createTenantPair();

    $probe = withTenant($companyA, fn () => TenantProbe::factory()->create([
        'company_id' => $companyA->id,
    ]));

    $this->actingAs($userB)
        ->getJson("/api/v1/tenant-probes/{$probe->id}")
        ->assertNotFound();
});

test('tenant probe route returns data for same tenant', function () {
    ['companyA' => $companyA, 'userA' => $userA] = createTenantPair();

    $probe = withTenant($companyA, fn () => TenantProbe::factory()->create([
        'company_id' => $companyA->id,
        'label' => 'visible',
    ]));

    $this->actingAs($userA)
        ->getJson("/api/v1/tenant-probes/{$probe->id}")
        ->assertOk()
        ->assertJsonPath('data.label', 'visible');
});

test('user queries are scoped when tenant context is set', function () {
    ['companyA' => $companyA, 'companyB' => $companyB, 'userA' => $userA, 'userB' => $userB] = createTenantPair();

    withTenant($companyA, function () use ($userA, $userB) {
        expect(User::query()->pluck('id'))->toContain($userA->id)
            ->not->toContain($userB->id);
    });
});

test('login still resolves users without tenant context', function () {
    ['userA' => $userA] = createTenantPair();

    CurrentTenant::forget();

    expect(User::query()->where('email', $userA->email)->exists())->toBeTrue();
});
