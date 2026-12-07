<?php

namespace App\Http\Middleware;

use App\Domain\Platform\Features\FeatureResolver;
use App\Exceptions\FeatureDisabledException;
use App\Models\Company;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    public function __construct(private FeatureResolver $featureResolver) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new FeatureDisabledException($feature);
        }

        $user->loadMissing('company');
        $company = $user->company;

        if (! $company instanceof Company || ! $this->featureResolver->resolve($company, $feature)) {
            throw new FeatureDisabledException($feature);
        }

        return $next($request);
    }
}
