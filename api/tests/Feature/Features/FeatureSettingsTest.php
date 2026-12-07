<?php

use App\Domain\Platform\Features\FeatureCache;
use App\Domain\Platform\Features\FeatureCatalog;
use App\Domain\Platform\Features\FeatureResolver;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Laravel\Pennant\Feature;

test('owner can list feature flags with plan source', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'starter');
    seedTenantRoles($company);
    $user = User::factory()->for($company)->create();
    assignTenantRole($user, 'owner');

    $this->actingAs($user)
        ->getJson('/api/v1/settings/features')
        ->assertOk()
        ->assertJsonPath('data.plan_key', 'starter')
        ->assertJsonFragment([
            'key' => 'automation_builder',
            'enabled' => false,
            'source' => 'plan',
            'can_toggle' => false,
        ])
        ->assertJsonFragment([
            'key' => 'automation_engine',
            'enabled' => true,
            'source' => 'plan',
            'can_toggle' => true,
        ]);
});

test('owner can disable a plan feature and reset the override', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'professional');
    seedTenantRoles($company);
    $user = User::factory()->for($company)->create();
    assignTenantRole($user, 'owner');

    $this->actingAs($user)
        ->patchJson('/api/v1/settings/features', [
            'feature' => 'tire_hotel',
            'enabled' => false,
        ])
        ->assertOk()
        ->assertJsonFragment([
            'key' => 'tire_hotel',
            'enabled' => false,
            'source' => 'override',
            'has_override' => true,
        ]);

    expect(app(FeatureResolver::class)->resolve($company->fresh(), 'tire_hotel'))->toBeFalse();

    $this->actingAs($user)
        ->patchJson('/api/v1/settings/features', [
            'feature' => 'tire_hotel',
            'enabled' => null,
        ])
        ->assertOk()
        ->assertJsonFragment([
            'key' => 'tire_hotel',
            'enabled' => true,
            'source' => 'plan',
            'has_override' => false,
        ]);

    $audit = AuditLog::query()->where('action', 'feature.override')->latest('created_at')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->company_id)->toBe($company->id);
});

test('starter tenant cannot enable a professional feature', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'starter');
    seedTenantRoles($company);
    $user = User::factory()->for($company)->create();
    assignTenantRole($user, 'owner');

    $this->actingAs($user)
        ->patchJson('/api/v1/settings/features', [
            'feature' => 'automation_builder',
            'enabled' => true,
        ])
        ->assertForbidden()
        ->assertJsonPath('type', 'https://werkstatt-os.de/problems/feature-disabled');
});

test('mechanic cannot manage feature flags', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->for($company)->create();
    assignTenantRole($user, 'mechanic');

    $this->actingAs($user)
        ->getJson('/api/v1/settings/features')
        ->assertForbidden();
});

test('kill switch blocks tenant toggle', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'professional');
    seedTenantRoles($company);
    $user = User::factory()->for($company)->create();
    assignTenantRole($user, 'owner');

    Feature::getDriver()->set(FeatureCatalog::killSwitchName('plantafel'), null, true);
    FeatureCache::forget($company);

    $this->actingAs($user)
        ->patchJson('/api/v1/settings/features', [
            'feature' => 'plantafel',
            'enabled' => true,
        ])
        ->assertForbidden();
});
