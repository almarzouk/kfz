<?php

namespace App\Support\Auth;

use App\Support\Tenancy\CurrentTenant;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;

/**
 * Session/credential lookups happen before the tenant is known, so they run in
 * an explicit RLS bypass window. Everything after authentication is scoped by
 * SetTenantContext / SetPortalContext as usual.
 */
final class RlsAwareEloquentUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        return CurrentTenant::withoutRls(fn () => parent::retrieveById($identifier));
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        return CurrentTenant::withoutRls(fn () => parent::retrieveByToken($identifier, $token));
    }

    public function updateRememberToken(UserContract $user, #[\SensitiveParameter] $token)
    {
        CurrentTenant::withoutRls(function () use ($user, $token): void {
            parent::updateRememberToken($user, $token);
        });
    }

    /** @param array<string, mixed> $credentials */
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        return CurrentTenant::withoutRls(fn () => parent::retrieveByCredentials($credentials));
    }

    /** @param array<string, mixed> $credentials */
    public function rehashPasswordIfRequired(UserContract $user, #[\SensitiveParameter] array $credentials, bool $force = false)
    {
        CurrentTenant::withoutRls(function () use ($user, $credentials, $force): void {
            parent::rehashPasswordIfRequired($user, $credentials, $force);
        });
    }
}
