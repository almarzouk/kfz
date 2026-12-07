<?php

namespace App\Http\Middleware;

use App\Support\Observability\DegradedPath;
use App\Support\Observability\SentryContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSentryContext
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        DegradedPath::resetCycle();
        SentryContext::pushScope();
        SentryContext::applyFromRequest($request);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        SentryContext::popScope();
    }
}
