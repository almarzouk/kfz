<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->company !== null && $user->company->isSuspended()) {
            return response()->json([
                'type' => 'https://werkstatt-os.de/problems/tenant-suspended',
                'title' => 'Tenant Suspended',
                'status' => 423,
                'detail' => 'This workshop account is temporarily suspended.',
            ], 423, ['Content-Type' => 'application/problem+json']);
        }

        return $next($request);
    }
}
