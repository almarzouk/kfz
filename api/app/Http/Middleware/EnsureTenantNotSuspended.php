<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects staff requests of suspended workshops (423) and of locked users
 * (401), so a platform-admin suspension or lock also ends running sessions,
 * not only future logins.
 */
class EnsureTenantNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isDisabled()) {
            return response()->json([
                'type' => 'https://werkstatt-os.de/problems/account-locked',
                'title' => 'Account Locked',
                'status' => 401,
                'detail' => 'This account has been locked.',
            ], 401, ['Content-Type' => 'application/problem+json']);
        }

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
