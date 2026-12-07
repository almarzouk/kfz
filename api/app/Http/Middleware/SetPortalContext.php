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
            $account->loadMissing('customer');
            CurrentTenant::set($account->company_id);
            CurrentTenant::applyDatabaseContext();
        }

        try {
            return $next($request);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }
}
