<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For public entry points that must resolve the tenant themselves (login,
 * signup, invitations, kiosk pairing, signed links, webhooks): RLS is bypassed
 * until the request applies a tenant context, after which policies apply again.
 */
final class AllowPreTenantLookups
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        CurrentTenant::beginPreTenantBypass();

        try {
            return $next($request);
        } finally {
            CurrentTenant::endPreTenantBypass();
        }
    }
}
