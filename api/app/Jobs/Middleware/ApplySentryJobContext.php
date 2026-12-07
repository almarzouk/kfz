<?php

namespace App\Jobs\Middleware;

use App\Support\Observability\SentryContext;
use Closure;

class ApplySentryJobContext
{
    /**
     * @param  Closure(object): mixed  $next
     */
    public function handle(object $job, Closure $next): mixed
    {
        SentryContext::applyForJob($job::class);

        return $next($job);
    }
}
