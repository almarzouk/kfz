<?php

namespace App\Http\Middleware;

use App\Support\Demo\DemoMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the demo preview endpoints (`/api/v1/demo/*`): only read-only demo
 * users (users.is_demo = true) may call them. Everyone else gets 403, so real
 * tenants can never reach the simulated SMS or checkout paths.
 */
class EnsureDemoUser
{
    public const MESSAGE = 'Nur im Demo-Zugang verfügbar.';

    public function __construct(private readonly DemoMode $demoMode) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->demoMode->isDemoUser($request->user())) {
            return response()->json(['message' => self::MESSAGE], 403);
        }

        return $next($request);
    }
}
