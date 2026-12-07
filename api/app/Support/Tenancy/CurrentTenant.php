<?php

namespace App\Support\Tenancy;

use App\Models\Company;
use App\Support\Tenancy\Exceptions\TenantContextMissing;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class CurrentTenant
{
    private static ?string $id = null;

    private static ?Company $company = null;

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
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("SELECT set_config('app.company_id', ?, false)", [self::id()]);
    }

    public static function clearDatabaseContext(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        try {
            DB::statement("SELECT set_config('app.company_id', '', false)");
        } catch (QueryException) {
            // Transaction may already be aborted; rollback will reset the session.
        }
    }

    public static function forget(): void
    {
        self::$id = null;
        self::$company = null;
    }
}
