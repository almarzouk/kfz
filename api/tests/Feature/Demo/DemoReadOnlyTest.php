<?php

use App\Domain\Platform\Demo\DemoWorkshop;
use App\Models\Customer;
use App\Models\User;
use App\Support\Demo\DemoMode;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

const DEMO_SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

beforeEach(function () {
    Storage::fake('invoices_archive');
    Storage::fake('documents');

    config([
        'kfz_demo.seed_enabled' => true,
        'kfz_demo.customers' => 5,
        'kfz_demo.readonly.password' => 'Demo-Passw0rd-Test',
        'kfz_demo.accounts.owner.password' => 'Owner-Passw0rd-Test',
    ]);

    $this->demoCompany = app(DemoWorkshop::class)->seed();
    $this->demoUser = User::withoutCompanyScope()->where('email', 'demo@kfz.example')->firstOrFail();
    $this->ownerUser = User::withoutCompanyScope()->where('email', config('kfz_demo.accounts.owner.email'))->firstOrFail();
});

/**
 * Staff routes protected by the `auth` middleware (web/sanctum guard). Portal
 * routes use the portal guard, which a staff demo user can never satisfy.
 *
 * @return list<array{method: string, uri: string, route: RoutingRoute}>
 */
function staffWriteRoutes(): array
{
    $result = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        $authMiddleware = collect($route->gatherMiddleware())
            ->filter(fn (mixed $m): bool => is_string($m) && ($m === 'auth' || str_starts_with($m, 'auth:')));

        // Portal and platform-admin routes use other guards a staff user never satisfies
        // (the demo platform admin is covered in tests/Feature/Admin).
        if ($authMiddleware->isEmpty() || $authMiddleware->contains(fn (string $m): bool => str_contains($m, 'portal') || str_contains($m, 'platform'))) {
            continue;
        }

        foreach ($route->methods() as $method) {
            if (in_array($method, DEMO_SAFE_METHODS, true)) {
                continue;
            }

            $result[] = ['method' => $method, 'uri' => $route->uri(), 'route' => $route];
        }
    }

    return $result;
}

function concretePath(string $uri): string
{
    return '/'.preg_replace('/\{[^}]+\}/', (string) Str::uuid7(), $uri);
}

test('route sweep: every authenticated write route rejects the demo user', function () {
    $routes = staffWriteRoutes();

    // Guards against the sweep silently matching nothing.
    expect(count($routes))->toBeGreaterThan(80);

    // The explicit, complete list of non-GET exceptions for demo users.
    $exceptions = ['api/v1/auth/logout', 'api/v1/demo/sms/preview', 'api/v1/demo/checkout'];
    $exempt = collect($routes)->filter(fn (array $r): bool => in_array($r['uri'], $exceptions, true));
    expect($exempt->pluck('uri')->sort()->values()->all())->toBe(collect($exceptions)->sort()->values()->all());
    expect(config('kfz_demo.demo_preview_routes'))->toBe(['api/v1/demo/sms/preview', 'api/v1/demo/checkout']);
    expect(config('kfz_demo.allowed_write_routes'))->toBe([
        'api/v1/auth/logout',
        'api/v1/auth/login',
        'api/v1/admin/auth/logout',
        'api/v1/admin/auth/login',
    ]);

    $checked = 0;

    foreach ($routes as ['method' => $method, 'uri' => $uri]) {
        if (in_array($uri, $exceptions, true)) {
            continue;
        }

        $response = $this->actingAs($this->demoUser)->json($method, concretePath($uri), ['name' => 'x']);

        expect($response->status())->toBe(403, "{$method} {$uri} returned {$response->status()}");
        expect($response->json())->toBe([
            'message' => 'Demo-Modus: Änderungen sind deaktiviert',
            'demo_mode' => true,
        ], "{$method} {$uri}");

        $checked++;
    }

    expect($checked)->toBe(count($routes) - count($exceptions));
    expect(Customer::withoutCompanyScope()->where('company_id', $this->demoCompany->id)->count())->toBe(5);
});

test('demo user can read the key screens', function (string $path) {
    $path = strtr($path, [
        '{from}' => now()->startOfWeek()->toDateString(),
        '{to}' => now()->endOfWeek()->toDateString(),
    ]);

    $this->actingAs($this->demoUser)->getJson($path)->assertOk();
})->with([
    '/api/v1/me',
    '/api/v1/auth/session',
    '/api/v1/dashboard',
    '/api/v1/customers',
    '/api/v1/vehicles',
    '/api/v1/work-orders',
    '/api/v1/billing-documents',
    '/api/v1/payments',
    '/api/v1/appointments?from={from}&to={to}',
    '/api/v1/employees',
    '/api/v1/plantafel?from={from}&to={to}',
    '/api/v1/receivables/aging',
    '/api/v1/automation/ledger',
]);

test('me exposes the demo flag', function () {
    $this->actingAs($this->demoUser)->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.user.is_demo', true);

    $this->actingAs($this->ownerUser)->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.user.is_demo', false);
});

test('demo user can open a customer detail page', function () {
    $customer = Customer::withoutCompanyScope()->where('company_id', $this->demoCompany->id)->firstOrFail();

    $this->actingAs($this->demoUser)->getJson("/api/v1/customers/{$customer->id}")->assertOk();
    $this->actingAs($this->demoUser)->getJson("/api/v1/customers/{$customer->id}/timeline")->assertOk();
});

test('side-effect GET endpoints are blocked for the demo user', function (string $path) {
    $this->actingAs($this->demoUser)->getJson($path)
        ->assertForbidden()
        ->assertExactJson(['message' => DemoMode::MESSAGE, 'demo_mode' => true]);
})->with([
    '/api/v1/datev/export?year=2026&month=1',
    '/api/v1/platform/billing',
    '/api/v1/customer-subscriptions/sepa-export',
]);

test('blocked GET list only names existing routes', function () {
    $uris = collect(Route::getRoutes()->getRoutes())->map(fn (RoutingRoute $route): string => $route->uri());

    foreach (config('kfz_demo.blocked_get_routes') as $uri) {
        expect($uris->contains($uri))->toBeTrue("{$uri} is not a registered route");
    }
});

test('demo user can log in and log out', function () {
    $this->postJson('/api/v1/auth/login', [
        'email' => 'demo@kfz.example',
        'password' => 'Demo-Passw0rd-Test',
    ])->assertOk()->assertJsonPath('data.is_demo', true);

    $this->actingAs($this->demoUser)->postJson('/api/v1/auth/logout')->assertOk();
});

test('a normal user is never answered with demo mode', function () {
    foreach (staffWriteRoutes() as ['method' => $method, 'uri' => $uri]) {
        $response = $this->actingAs($this->ownerUser)->json($method, concretePath($uri), ['name' => 'x']);
        $body = $response->baseResponse instanceof JsonResponse ? $response->json() : null;

        expect(is_array($body) ? ($body['demo_mode'] ?? null) : null)->toBeNull("{$method} {$uri}");
    }
});

test('a normal user can still write', function () {
    $this->actingAs($this->ownerUser)->postJson('/api/v1/customers', [
        'type' => 'private',
        'first_name' => 'Erika',
        'last_name' => 'Musterfrau',
        'email' => 'erika.musterfrau@example.de',
    ])->assertCreated();

    $this->actingAs($this->ownerUser)->getJson('/api/v1/platform/billing')->assertOk();
});
