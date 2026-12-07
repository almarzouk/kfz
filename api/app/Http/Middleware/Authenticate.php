<?php

namespace App\Http\Middleware;

use App\Support\Demo\DemoMode;
use Closure;
use Illuminate\Auth\Middleware\Authenticate as BaseAuthenticate;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Replaces the framework `auth` middleware alias so every authenticated route —
 * including routes added later — is covered by the demo read-only guard.
 */
class Authenticate extends BaseAuthenticate
{
    public function __construct(Auth $auth, private readonly DemoMode $demoMode)
    {
        parent::__construct($auth);
    }

    /**
     * @param  Closure(Request): Response  $next
     * @param  string  ...$guards
     */
    public function handle($request, Closure $next, ...$guards): mixed
    {
        $this->authenticate($request, $guards);

        if ($this->demoMode->blocks($request, $request->user())) {
            return $this->demoMode->response();
        }

        return $next($request);
    }
}
