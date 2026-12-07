<?php

namespace App\Jobs\Middleware;

use App\Support\Tenancy\CurrentTenant;
use Closure;

class RestoreTenantContext
{
    /**
     * @param  object{companyId: string}  $job
     * @param  Closure(object): mixed  $next
     */
    public function handle(object $job, Closure $next): mixed
    {
        CurrentTenant::set($job->companyId);
        CurrentTenant::applyDatabaseContext();

        try {
            return $next($job);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }
}
