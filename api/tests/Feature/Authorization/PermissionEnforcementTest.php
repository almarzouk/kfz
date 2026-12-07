<?php

use App\Models\Company;
use App\Models\User;
use App\Support\Authorization\DefaultRoleMatrix;
use App\Support\Authorization\PermissionRegistry;
use Spatie\Permission\Models\Permission;

test('permissions sync is idempotent', function () {
    $this->artisan('permissions:sync')->assertSuccessful();
    $countAfterFirst = Permission::query()->count();

    $this->artisan('permissions:sync')->assertSuccessful();

    expect(Permission::query()->count())->toBe($countAfterFirst);
    expect(Permission::query()->where('name', 'customers.view')->exists())->toBeTrue();
});

test('permissions sync reports orphan permissions without deleting them', function () {
    $this->artisan('permissions:sync')->assertSuccessful();

    Permission::query()->create([
        'name' => 'legacy.permission',
        'guard_name' => PermissionRegistry::GUARD_WEB,
    ]);

    $this->artisan('permissions:sync')
        ->expectsOutputToContain('legacy.permission')
        ->assertSuccessful();

    expect(Permission::query()->where('name', 'legacy.permission')->exists())->toBeTrue();
});

test('customers probe rejects users without customers.view', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);

    $this->actingAs($user)
        ->getJson('/api/v1/_dev/customers-probe')
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json');
});

test('customers probe allows users with customers.view', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);
    assignTenantRole($user, 'office');

    $this->actingAs($user)
        ->getJson('/api/v1/_dev/customers-probe')
        ->assertOk()
        ->assertJsonPath('data.ok', true);
});

test('default role matrix grants expected customer permissions', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);

    $matrix = DefaultRoleMatrix::permissionsByRole();

    foreach (DefaultRoleMatrix::roleNames() as $roleName) {
        $user = User::factory()->create(['company_id' => $company->id]);
        assignTenantRole($user, $roleName);

        $hasCustomersView = in_array('customers.view', $matrix[$roleName], true);

        expect($user->hasPermissionTo('customers.view'))->toBe($hasCustomersView);
    }
});

test('owner role receives all registry permissions', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);
    assignTenantRole($user, 'owner');

    $expected = PermissionRegistry::names();

    expect($user->getAllPermissions()->pluck('name')->sort()->values()->all())
        ->toBe(collect($expected)->sort()->values()->all());
});

test('me endpoint returns role permissions', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);
    assignTenantRole($user, 'mechanic');

    $this->actingAs($user);

    $response = $this->getJson('/api/v1/me')->assertOk();

    expect($response->json('data.permissions'))->toContain('work_orders.view')
        ->and($response->json('data.permissions'))->not->toContain('customers.delete');
});
