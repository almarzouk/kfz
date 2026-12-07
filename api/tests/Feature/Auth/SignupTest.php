<?php

use App\Domain\Platform\Actions\ProvisionTenant;
use App\Models\Company;
use App\Models\TenantCounter;
use App\Models\TenantSignup;
use App\Models\User;
use App\Support\Authorization\DefaultRoleMatrix;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

test('signup creates trial tenant and logs in owner', function () {
    $started = microtime(true);

    $response = $this->postJson('/api/v1/auth/signup', [
        'company_name' => 'Meyer KFZ',
        'name' => 'Max Meyer',
        'email' => 'signup@meyer.example',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $elapsed = microtime(true) - $started;

    $response->assertCreated()
        ->assertJsonPath('data.email', 'signup@meyer.example')
        ->assertJsonPath('data.company.name', 'Meyer KFZ');

    expect($elapsed)->toBeLessThan(5.0);

    $company = Company::query()->with('plan')->where('name', 'Meyer KFZ')->first();
    expect($company)->not->toBeNull();
    expect($company->billing_status)->toBe('trialing');
    expect($company->plan?->key)->toBe('starter');
    expect($company->trial_ends_at)->not->toBeNull();
    expect($company->onboarded_at)->toBeNull();
    expect($company->settings)->toHaveKeys(['onboarding', 'recipe_placeholders', 'default_roles']);

    $user = User::withoutCompanyScope()->where('email', 'signup@meyer.example')->first();
    expect($user)->not->toBeNull();
    expect($user->company_id)->toBe($company->id);

    expect(TenantCounter::withoutCompanyScope()->where('company_id', $company->id)->count())->toBe(3);

    /** @var PermissionRegistrar $registrar */
    $registrar = app(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId($company->id);

    expect(Role::query()->where('company_id', $company->id)->pluck('name')->all())
        ->toEqualCanonicalizing(DefaultRoleMatrix::roleNames());
    expect($user->hasRole('owner'))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('second signup with same email is rejected cleanly', function () {
    User::factory()->create([
        'email' => 'existing@meyer.example',
        'password' => Hash::make('Password123!'),
    ]);

    $this->postJson('/api/v1/auth/signup', [
        'company_name' => 'Other Werkstatt',
        'name' => 'Other Owner',
        'email' => 'existing@meyer.example',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'An account with this email already exists.');
});

test('provisioning is idempotent with idempotency key', function () {
    $key = 'signup-test-key-'.uniqid();

    $first = $this->postJson('/api/v1/auth/signup', [
        'company_name' => 'Idempotent GmbH',
        'name' => 'Ida Owner',
        'email' => 'ida@idempotent.example',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ], ['Idempotency-Key' => $key])->assertCreated();

    $companyCountBefore = Company::query()->count();
    $userCountBefore = User::withoutCompanyScope()->count();

    $second = $this->postJson('/api/v1/auth/signup', [
        'company_name' => 'Idempotent GmbH',
        'name' => 'Ida Owner',
        'email' => 'ida@idempotent.example',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ], ['Idempotency-Key' => $key])->assertCreated();

    expect($second->json('data.id'))->toBe($first->json('data.id'));
    expect(Company::query()->count())->toBe($companyCountBefore);
    expect(User::withoutCompanyScope()->count())->toBe($userCountBefore);
    expect(TenantSignup::query()->where('idempotency_key', $key)->count())->toBe(1);
});

test('provision tenant action seeds counters and settings', function () {
    $action = app(ProvisionTenant::class);

    $result = $action->execute(
        companyName: 'Action Test Werkstatt',
        ownerName: 'Action Owner',
        email: 'action@test.example',
        password: 'Password123!',
    );

    $company = $result['company'];

    expect($company->settings['default_roles'] ?? [])->toHaveCount(5);
    expect($company->settings['recipe_placeholders'] ?? [])->toHaveCount(5);
    expect(TenantCounter::withoutCompanyScope()->where('company_id', $company->id)->pluck('counter_key')->all())
        ->toEqualCanonicalizing(['invoice', 'quote', 'work_order']);

    /** @var PermissionRegistrar $registrar */
    $registrar = app(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId($company->id);

    expect(Role::query()->where('company_id', $company->id)->pluck('name')->all())
        ->toEqualCanonicalizing(DefaultRoleMatrix::roleNames());
    expect($result['user']->hasRole('owner'))->toBeTrue();
});
