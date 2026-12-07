<?php

use App\Domain\Platform\Features\FeatureResolver;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

const ADMIN_STAFF_PASSWORD = 'Staff-Passw0rd-Test';

beforeEach(function () {
    $this->company = Company::factory()->create(['name' => 'Autohaus Beispiel']);
    $this->staff = User::factory()->create([
        'company_id' => $this->company->id,
        'password' => Hash::make(ADMIN_STAFF_PASSWORD),
    ]);
    seedTenantRoles($this->company);
    assignTenantRole($this->staff, 'owner');
    $this->admin = PlatformAdmin::factory()->create();
});

function staffLogin(User $user): TestResponse
{
    resetToStaffGuard();

    return test()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => ADMIN_STAFF_PASSWORD,
    ]);
}

function platformAuditFor(string $action, string $subjectId): ?AuditLog
{
    return AuditLog::query()
        ->where('action', $action)
        ->where('subject_id', $subjectId)
        ->first();
}

test('suspend blocks the workshop login and running sessions; reactivate restores them', function () {
    actingAsPlatformAdmin($this->admin);

    $this->postJson("/api/v1/admin/workshops/{$this->company->id}/suspend", ['reason' => 'Zahlung offen'])
        ->assertOk()
        ->assertJsonPath('data.is_suspended', true)
        ->assertJsonPath('data.billing_status', 'suspended');

    staffLogin($this->staff)->assertStatus(423);

    $this->actingAs($this->staff)->getJson('/api/v1/me')->assertStatus(423);

    actingAsPlatformAdmin($this->admin);
    $this->postJson("/api/v1/admin/workshops/{$this->company->id}/reactivate")
        ->assertOk()
        ->assertJsonPath('data.is_suspended', false)
        ->assertJsonPath('data.billing_status', 'trialing');

    staffLogin($this->staff)->assertOk();
});

test('suspend also blocks the customer portal of that workshop', function () {
    $customer = withTenant($this->company, fn () => Customer::factory()->create(['company_id' => $this->company->id]));

    actingAsPlatformAdmin($this->admin);
    $this->postJson("/api/v1/admin/workshops/{$this->company->id}/suspend")->assertOk();

    actingAsPortal($this->company, $customer);
    $this->getJson('/api/v1/portal/dashboard')->assertStatus(423);
});

test('lock blocks the user login and running sessions; unlock restores them', function () {
    actingAsPlatformAdmin($this->admin);

    $this->postJson("/api/v1/admin/users/{$this->staff->id}/lock")
        ->assertOk()
        ->assertJsonPath('data.is_locked', true);

    staffLogin($this->staff)->assertUnprocessable();
    $this->actingAs($this->staff->refresh())->getJson('/api/v1/me')->assertUnauthorized();

    actingAsPlatformAdmin($this->admin);
    $this->postJson("/api/v1/admin/users/{$this->staff->id}/unlock")
        ->assertOk()
        ->assertJsonPath('data.is_locked', false);

    staffLogin($this->staff)->assertOk();
});

test('plan change updates the workshop plan and its features', function () {
    actingAsPlatformAdmin($this->admin);

    expect(app(FeatureResolver::class)->resolve($this->company, 'tire_hotel'))->toBeFalse();

    $this->patchJson("/api/v1/admin/workshops/{$this->company->id}/plan", ['plan_key' => 'enterprise'])
        ->assertOk()
        ->assertJsonPath('data.plan.key', 'enterprise');

    expect($this->company->refresh()->plan?->key)->toBe('enterprise')
        ->and(app(FeatureResolver::class)->resolve($this->company, 'tire_hotel'))->toBeTrue();

    $this->patchJson("/api/v1/admin/workshops/{$this->company->id}/plan", ['plan_key' => 'nope'])
        ->assertUnprocessable();
});

test('feature overrides can be set and reset, within what the plan allows', function () {
    actingAsPlatformAdmin($this->admin);
    $path = "/api/v1/admin/workshops/{$this->company->id}/features";

    // Starter plan: tire hotel is not included, so it cannot be forced on.
    $this->patchJson("{$path}/tire_hotel", ['enabled' => true])->assertUnprocessable();

    // Included by default: can be switched off and back to the plan default.
    $this->patchJson("{$path}/inventory_module", ['enabled' => false])->assertOk();
    expect(app(FeatureResolver::class)->resolve($this->company, 'inventory_module'))->toBeFalse();

    $response = $this->patchJson("{$path}/inventory_module", ['enabled' => null])->assertOk();
    $feature = collect($response->json('data.features'))->firstWhere('key', 'inventory_module');
    expect($feature['has_override'])->toBeFalse()
        ->and($feature['enabled'])->toBeTrue();

    $this->patchJson("{$path}/does_not_exist", ['enabled' => true])->assertNotFound();
    $this->patchJson("{$path}/inventory_module", [])->assertUnprocessable();
});

test('every admin action writes an audit entry', function () {
    actingAsPlatformAdmin($this->admin);
    $companyPath = "/api/v1/admin/workshops/{$this->company->id}";

    $this->postJson("{$companyPath}/suspend", ['reason' => 'Test'])->assertOk();
    $this->postJson("{$companyPath}/reactivate")->assertOk();
    $this->patchJson("{$companyPath}/plan", ['plan_key' => 'professional'])->assertOk();
    $this->patchJson("{$companyPath}/features/inventory_module", ['enabled' => false])->assertOk();
    $this->postJson("/api/v1/admin/users/{$this->staff->id}/lock")->assertOk();
    $this->postJson("/api/v1/admin/users/{$this->staff->id}/unlock")->assertOk();

    $expected = [
        ['platform.workshop.suspended', $this->company->id],
        ['platform.workshop.reactivated', $this->company->id],
        ['platform.workshop.plan_changed', $this->company->id],
        ['platform.workshop.feature_override_changed', $this->company->id],
        ['platform.user.locked', $this->staff->id],
        ['platform.user.unlocked', $this->staff->id],
    ];

    foreach ($expected as [$action, $subjectId]) {
        $entry = platformAuditFor($action, $subjectId);

        expect($entry)->not->toBeNull($action)
            ->and($entry->getAttribute('actor_type'))->toBe('platform_admin')
            ->and($entry->getAttribute('actor_id'))->toBe($this->admin->id)
            ->and($entry->getAttribute('company_id'))->toBe($this->company->id);
    }

    expect(platformAuditFor('platform.workshop.suspended', $this->company->id)?->changes)
        ->toMatchArray(['before' => ['billing_status' => 'trialing', 'suspended_at' => null]])
        ->and(platformAuditFor('platform.workshop.plan_changed', $this->company->id)?->changes)
        ->toEqual(['before' => ['plan' => 'starter'], 'after' => ['plan' => 'professional']]);

    // The audit viewer finds them, filtered by workshop and action prefix.
    $this->getJson("/api/v1/admin/audit-logs?company_id={$this->company->id}&action=platform.")
        ->assertOk()
        ->assertJsonPath('meta.total', 6)
        ->assertJsonPath('data.0.actor_name', $this->admin->name)
        ->assertJsonPath('data.0.company_name', 'Autohaus Beispiel');
});

test('a rejected feature toggle is not audited', function () {
    actingAsPlatformAdmin($this->admin);

    $this->patchJson("/api/v1/admin/workshops/{$this->company->id}/features/tire_hotel", ['enabled' => true])
        ->assertUnprocessable();

    expect(platformAuditFor('platform.workshop.feature_override_changed', $this->company->id))->toBeNull();
});

test('unknown workshops and users return 404', function () {
    actingAsPlatformAdmin($this->admin);
    $missing = (string) Str::uuid7();

    $this->getJson("/api/v1/admin/workshops/{$missing}")->assertNotFound();
    $this->postJson("/api/v1/admin/workshops/{$missing}/suspend")->assertNotFound();
    $this->postJson("/api/v1/admin/users/{$missing}/lock")->assertNotFound();
    $this->getJson('/api/v1/admin/workshops/not-a-uuid')->assertNotFound();
});
