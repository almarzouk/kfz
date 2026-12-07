<?php

use App\Domain\Platform\Features\FeatureCache;
use App\Domain\Platform\Features\FeatureCatalog;
use App\Domain\Platform\Features\FeatureResolver;
use App\Models\Company;
use App\Models\PlanFeature;
use App\Models\User;
use Laravel\Pennant\Feature;

test('kill switch wins over tenant override', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'professional');

    Feature::for($company)->activate('automation_builder');
    FeatureCache::forget($company);

    expect(app(FeatureResolver::class)->resolve($company, 'automation_builder'))->toBeTrue();

    Feature::getDriver()->set(FeatureCatalog::killSwitchName('automation_builder'), null, true);
    FeatureCache::forget($company);

    expect(app(FeatureResolver::class)->resolve($company, 'automation_builder'))->toBeFalse();
});

test('tenant override wins over plan entitlement', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'starter');

    expect(app(FeatureResolver::class)->resolve($company, 'automation_builder'))->toBeFalse();

    Feature::for($company)->activate('automation_builder');
    FeatureCache::forget($company);

    expect(app(FeatureResolver::class)->resolve($company, 'automation_builder'))->toBeTrue();
});

test('plan matrix change reflects after cache invalidation', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'starter');

    $resolver = app(FeatureResolver::class);

    expect($resolver->resolve($company, 'automation_builder'))->toBeFalse();

    $planFeature = PlanFeature::query()
        ->whereHas('plan', fn ($query) => $query->where('key', 'starter'))
        ->where('feature', 'automation_builder')
        ->firstOrFail();

    $planFeature->update(['enabled' => true]);
    FeatureCache::forget($company);

    expect($resolver->resolve($company, 'automation_builder'))->toBeTrue();
});

test('starter tenant is rejected from automation probe route', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'starter');
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);
    assignTenantRole($user, 'owner');

    $this->actingAs($user)
        ->getJson('/api/v1/_dev/automation-probe')
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://werkstatt-os.de/problems/feature-disabled')
        ->assertJsonPath('feature', 'automation_builder');
});

test('professional tenant can access automation probe route', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'professional');
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);
    assignTenantRole($user, 'owner');

    $this->actingAs($user)
        ->getJson('/api/v1/_dev/automation-probe')
        ->assertOk()
        ->assertJsonPath('data.ok', true);
});

test('me endpoint returns resolved feature flags', function () {
    $company = Company::factory()->create();
    assignPlan($company, 'starter');
    $user = User::factory()->create(['company_id' => $company->id]);

    seedTenantRoles($company);
    assignTenantRole($user, 'owner');

    $this->actingAs($user);

    $response = $this->getJson('/api/v1/me')->assertOk();

    expect($response->json('data.features.automation_engine'))->toBeTrue()
        ->and($response->json('data.features.automation_builder'))->toBeFalse()
        ->and($response->json('data.limits.automation_sends'))->toBe(150);
});
