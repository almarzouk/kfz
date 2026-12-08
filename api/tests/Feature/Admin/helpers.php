<?php

use App\Models\PlatformAdmin;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

const ADMIN_ROUTE_PREFIX = 'api/v1/admin/';

/**
 * Every platform-admin route except the public login.
 *
 * @return list<array{method: string, uri: string}>
 */
function platformAdminRoutes(): array
{
    $result = [];

    /** @var RoutingRoute $route */
    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (! str_starts_with($route->uri(), ADMIN_ROUTE_PREFIX) || in_array($route->uri(), ['api/v1/admin/auth/login', 'api/v1/admin/auth/demo-login'], true)) {
            continue;
        }

        foreach ($route->methods() as $method) {
            if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                continue;
            }

            $result[] = ['method' => $method, 'uri' => $route->uri()];
        }
    }

    return $result;
}

/** @param array<string, string> $bindings */
function platformAdminPath(string $uri, array $bindings): string
{
    return '/'.preg_replace_callback(
        '/\{([^}]+)\}/',
        fn (array $match): string => $bindings[$match[1]] ?? throw new RuntimeException("No binding for {$match[1]}"),
        $uri,
    );
}

function actingAsPlatformAdmin(?PlatformAdmin $admin = null): PlatformAdmin
{
    $admin ??= PlatformAdmin::factory()->create();
    test()->actingAs($admin, 'platform');

    return $admin;
}

/** Tests share one app instance across requests: drop the admin guard before acting as staff. */
function resetToStaffGuard(): void
{
    Auth::forgetGuards();
    Auth::shouldUse('web');
}
