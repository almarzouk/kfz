<?php

namespace App\Support\Demo;

use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Read-only enforcement for demo users (users.is_demo = true) and the demo
 * platform admin (platform_admins.is_demo = true).
 *
 * Any non-safe HTTP method on an authenticated route is rejected, plus a short
 * list of GET endpoints that have side effects. Login and logout stay allowed.
 *
 * The only other non-safe routes a demo user may call are the demo preview
 * endpoints in `kfz_demo.demo_preview_routes` (simulated SMS and checkout).
 * They write nothing and are themselves restricted to demo users by
 * App\Http\Middleware\EnsureDemoUser.
 */
final class DemoMode
{
    public const MESSAGE = 'Demo-Modus: Änderungen sind deaktiviert';

    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function isDemoUser(mixed $user): bool
    {
        return ($user instanceof User || $user instanceof PlatformAdmin) && $user->is_demo;
    }

    public function blocks(Request $request, mixed $user): bool
    {
        if (! $this->isDemoUser($user)) {
            return false;
        }

        $uri = $this->routeUri($request->route());

        if (in_array($uri, $this->configuredRoutes('kfz_demo.allowed_write_routes'), true)) {
            return false;
        }

        if (in_array($uri, $this->configuredRoutes('kfz_demo.demo_preview_routes'), true)) {
            return false;
        }

        if (! in_array(strtoupper($request->getMethod()), self::SAFE_METHODS, true)) {
            return true;
        }

        return in_array($uri, $this->configuredRoutes('kfz_demo.blocked_get_routes'), true);
    }

    public function response(): JsonResponse
    {
        return response()->json([
            'message' => self::MESSAGE,
            'demo_mode' => true,
        ], 403);
    }

    private function routeUri(mixed $route): ?string
    {
        return $route instanceof Route ? ltrim($route->uri(), '/') : null;
    }

    /** @return list<string> */
    private function configuredRoutes(string $key): array
    {
        $routes = config($key, []);

        if (! is_array($routes)) {
            return [];
        }

        return array_values(array_filter($routes, 'is_string'));
    }
}
