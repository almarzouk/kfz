<?php

namespace App\Support\Observability;

use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\Request;
use Sentry\SentrySdk;
use Sentry\State\Scope;

final class SentryContext
{
    public static function applyFromRequest(Request $request): void
    {
        self::configure(function (Scope $scope) use ($request): void {
            $scope->setTag('company_id', self::companyId());
            $scope->setTag('route', self::routePattern($request));
            $scope->setTag('http.method', $request->method());

            $userId = $request->user()?->getAuthIdentifier();
            if ($userId !== null) {
                $scope->setUser(['id' => (string) $userId]);
            }
        });
    }

    public static function applyForJob(string $jobClass): void
    {
        self::configure(function (Scope $scope) use ($jobClass): void {
            $scope->setTag('company_id', self::companyId());
            $scope->setTag('job', $jobClass);
        });
    }

    public static function applyForCommand(string $command): void
    {
        self::configure(function (Scope $scope) use ($command): void {
            $scope->setTag('company_id', self::companyId());
            $scope->setTag('command', $command);
        });
    }

    public static function pushScope(): void
    {
        SentrySdk::getCurrentHub()->pushScope();
    }

    public static function popScope(): void
    {
        SentrySdk::getCurrentHub()->popScope();
    }

    public static function clear(): void
    {
        self::configure(function (Scope $scope): void {
            $scope->removeTag('company_id');
            $scope->removeTag('route');
            $scope->removeTag('http.method');
            $scope->removeTag('job');
            $scope->removeTag('command');
            $scope->removeUser();
        });
    }

    private static function companyId(): string
    {
        return CurrentTenant::checkSet() ? CurrentTenant::id() : 'none';
    }

    private static function routePattern(Request $request): string
    {
        $route = $request->route();

        if ($route === null) {
            return $request->path();
        }

        return (string) $route->uri();
    }

    /**
     * @param  callable(Scope): void  $callback
     */
    private static function configure(callable $callback): void
    {
        SentrySdk::getCurrentHub()->configureScope($callback);
    }
}
