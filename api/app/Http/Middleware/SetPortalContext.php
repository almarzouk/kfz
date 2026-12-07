<?php

namespace App\Http\Middleware;

use App\Models\Company;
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
            // Companies are not tenant-scoped, so this lookup needs no bypass.
            $company = Company::query()->find($account->company_id);

            if ($company === null || $company->isSuspended()) {
                return response()->json([
                    'type' => 'https://werkstatt-os.de/problems/tenant-suspended',
                    'title' => 'Tenant Suspended',
                    'status' => 423,
                    'detail' => 'This workshop account is temporarily suspended.',
                ], 423, ['Content-Type' => 'application/problem+json']);
            }

            CurrentTenant::set($account->company_id, $company);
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
