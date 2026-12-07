<?php

namespace App\Support\Tenancy;

use App\Models\Company;
use App\Support\Tenancy\Exceptions\TenantContextMissing;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Holds the tenant of the current request/job and mirrors it into the
 * Postgres session (`app.company_id`) so row-level security applies.
 *
 * Pre-tenant lookups (login, session restore, token/slug resolution) cannot
 * know the tenant yet. They run inside an explicit RLS bypass window
 * (`app.rls_bypass = 'on'`, honoured by every tenant_isolation policy):
 *
 * - withoutRls(): always bypasses for the duration of the callback.
 * - beginPreTenantBypass()/endPreTenantBypass(): request-level bypass that
 *   switches itself off as soon as a tenant context is applied.
 */
final class CurrentTenant
{
    private static ?string $id = null;

    private static ?Company $company = null;

    private static bool $tenantApplied = false;

    private static bool $preTenantBypass = false;

    private static int $bypassDepth = 0;

    public static function set(string $id, ?Company $company = null): void
    {
        self::$id = $id;
        self::$company = $company;
    }

    public static function id(): string
    {
        return self::$id ?? throw TenantContextMissing::forCurrentTenant();
    }

    public static function checkSet(): bool
    {
        return self::$id !== null;
    }

    /** @throws TenantContextMissing */
    public static function company(): Company
    {
        if (self::$company !== null) {
            return self::$company;
        }

        return self::$company = Company::query()->findOrFail(self::id());
    }

    public static function applyDatabaseContext(): void
    {
        self::$tenantApplied = true;

        if (! self::usesPostgres()) {
            return;
        }

        DB::statement(
            "SELECT set_config('app.company_id', ?, false), set_config('app.rls_bypass', ?, false)",
            [self::id(), self::bypassValue()],
        );
    }

    public static function clearDatabaseContext(): void
    {
        self::$tenantApplied = false;

        if (! self::usesPostgres()) {
            return;
        }

        try {
            DB::statement(
                "SELECT set_config('app.company_id', '', false), set_config('app.rls_bypass', ?, false)",
                [self::bypassValue()],
            );
        } catch (QueryException) {
            // Transaction may already be aborted; rollback will reset the session.
        }
    }

    public static function forget(): void
    {
        self::$id = null;
        self::$company = null;
    }

    /**
     * Run a trusted, tenant-agnostic lookup with RLS bypassed.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutRls(callable $callback): mixed
    {
        self::$bypassDepth++;
        self::syncBypass();

        try {
            return $callback();
        } finally {
            self::$bypassDepth--;
            self::syncBypass();
        }
    }

    public static function beginPreTenantBypass(): void
    {
        self::$preTenantBypass = true;
        self::syncBypass();
    }

    public static function endPreTenantBypass(): void
    {
        self::$preTenantBypass = false;
        self::syncBypass();
    }

    public static function bypassActive(): bool
    {
        return self::$bypassDepth > 0 || (self::$preTenantBypass && ! self::$tenantApplied);
    }

    private static function bypassValue(): string
    {
        return self::bypassActive() ? 'on' : '';
    }

    private static function syncBypass(): void
    {
        if (! self::usesPostgres()) {
            return;
        }

        try {
            DB::statement("SELECT set_config('app.rls_bypass', ?, false)", [self::bypassValue()]);
        } catch (QueryException) {
            // Transaction may already be aborted; rollback will reset the session.
        }
    }

    private static function usesPostgres(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql';
    }
}
