<?php

use App\Models\TenantProbe;
use Illuminate\Support\Facades\Route;
use Tests\Tenancy\RouteIsolationKit;

test('every api v1 route is classified for tenancy coverage', function () {
    $uris = collect(Route::getRoutes())
        ->map(fn ($route) => $route->uri())
        ->filter(fn (string $uri) => str_starts_with($uri, 'api/v1'))
        ->unique()
        ->sort()
        ->values();

    $unclassified = $uris->filter(
        fn (string $uri) => ! RouteIsolationKit::isClassified($uri),
    )->values();

    expect($unclassified->all())->toBe([], implode(', ', $unclassified->all()));
});

test('tenant isolated routes reject cross-tenant resource access', function () {
    ['companyA' => $companyA, 'userB' => $userB] = createTenantPair();

    $probe = withTenant($companyA, fn () => TenantProbe::factory()->create([
        'company_id' => $companyA->id,
    ]));

    foreach (RouteIsolationKit::tenantIsolatedRouteProbes() as $routeProbe) {
        $path = preg_replace('/\{[^}]+\}/', $probe->id, $routeProbe['pattern']);

        $this->actingAs($userB)
            ->json($routeProbe['method'], '/'.$path)
            ->assertNotFound();
    }
});
