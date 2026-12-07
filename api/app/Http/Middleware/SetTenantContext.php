<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $user->loadMissing('company');
            CurrentTenant::set($user->company_id, $user->company);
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
