<?php

namespace App\Http\Middleware;

use App\Models\PortalAccount;
use App\Support\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class SetPortalContext
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var PortalAccount|null $account */
        $account = Auth::guard('portal')->user();

        if ($account !== null) {
            CurrentTenant::set($account->company_id);
            CurrentTenant::applyDatabaseContext();
            // Only after the tenant context is applied: under row-level
            // security the customer is invisible before it.
            $account->loadMissing('customer');
        }

        try {
            return $next($request);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }
}
