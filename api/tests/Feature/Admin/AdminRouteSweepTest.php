<?php

use App\Models\Company;
use App\Models\Customer;
use App\Models\PlatformAdmin;
use App\Models\User;
use App\Support\Demo\DemoMode;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::fake(['*' => Http::response('ok')]);

    $this->company = Company::factory()->create();
    $this->staff = User::factory()->create(['company_id' => $this->company->id]);
    seedTenantRoles($this->company);
    assignTenantRole($this->staff, 'owner');

    $this->bindings = [
        'company' => $this->company->id,
        'user' => $this->staff->id,
        'feature' => 'tire_hotel',
    ];
});

test('the sweep covers every admin route', function () {
    $routes = collect(platformAdminRoutes());

    expect($routes)->toHaveCount(18)
        ->and($routes->where('method', 'GET')->count())->toBe(11);
});

test('guests get 401 on every admin route', function () {
    foreach (platformAdminRoutes() as ['method' => $method, 'uri' => $uri]) {
        $this->json($method, platformAdminPath($uri, $this->bindings))
            ->assertUnauthorized();
    }
});

test('a workshop owner session is rejected on every admin route', function () {
    foreach (platformAdminRoutes() as ['method' => $method, 'uri' => $uri]) {
        $status = $this->actingAs($this->staff)
            ->json($method, platformAdminPath($uri, $this->bindings))
            ->status();

        expect($status)->toBeIn([401, 403], "{$method} {$uri} returned {$status}");
    }

    expect($this->company->refresh()->isSuspended())->toBeFalse()
        ->and($this->staff->refresh()->isDisabled())->toBeFalse();
});

test('every workshop role is rejected on every admin route', function (string $role) {
    $user = User::factory()->create(['company_id' => $this->company->id]);
    assignTenantRole($user, $role);

    foreach (platformAdminRoutes() as ['method' => $method, 'uri' => $uri]) {
        $status = $this->actingAs($user)->json($method, platformAdminPath($uri, $this->bindings))->status();

        expect($status)->toBeIn([401, 403], "{$role}: {$method} {$uri} returned {$status}");
    }
})->with(['owner', 'manager', 'service_advisor', 'mechanic', 'office']);

test('a portal account is rejected on every admin route', function () {
    $customer = withTenant($this->company, fn () => Customer::factory()->create(['company_id' => $this->company->id]));
    actingAsPortal($this->company, $customer);

    foreach (platformAdminRoutes() as ['method' => $method, 'uri' => $uri]) {
        $status = $this->json($method, platformAdminPath($uri, $this->bindings))->status();

        expect($status)->toBeIn([401, 403], "{$method} {$uri} returned {$status}");
    }
});

test('the platform admin can read every admin endpoint', function () {
    actingAsPlatformAdmin();

    $checked = 0;

    foreach (platformAdminRoutes() as ['method' => $method, 'uri' => $uri]) {
        if ($method !== 'GET') {
            continue;
        }

        $this->getJson(platformAdminPath($uri, $this->bindings))->assertOk();
        $checked++;
    }

    expect($checked)->toBe(11);
});

test('the demo admin can read every admin endpoint', function () {
    actingAsPlatformAdmin(PlatformAdmin::factory()->demo()->create());

    foreach (platformAdminRoutes() as ['method' => $method, 'uri' => $uri]) {
        if ($method === 'GET') {
            $this->getJson(platformAdminPath($uri, $this->bindings))->assertOk();
        }
    }
});

test('the demo admin gets 403 demo_mode on every admin mutation', function () {
    actingAsPlatformAdmin(PlatformAdmin::factory()->demo()->create());

    $checked = 0;

    foreach (platformAdminRoutes() as ['method' => $method, 'uri' => $uri]) {
        if ($method === 'GET' || $uri === 'api/v1/admin/auth/logout') {
            continue;
        }

        $this->json($method, platformAdminPath($uri, $this->bindings), ['plan_key' => 'enterprise', 'enabled' => true, 'reason' => 'x'])
            ->assertForbidden()
            ->assertExactJson(['message' => DemoMode::MESSAGE, 'demo_mode' => true]);
        $checked++;
    }

    expect($checked)->toBe(6)
        ->and($this->company->refresh()->isSuspended())->toBeFalse()
        ->and($this->company->plan?->key)->toBe('starter')
        ->and($this->staff->refresh()->isDisabled())->toBeFalse();
});
