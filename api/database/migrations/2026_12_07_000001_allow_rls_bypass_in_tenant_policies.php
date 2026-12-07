<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pre-tenant lookups (session restore, login, invitation/kiosk/approval token
 * resolution) must find rows before the tenant is known. When the app connects
 * as a role without BYPASSRLS, every tenant_isolation policy therefore also
 * accepts an explicit, short-lived bypass flag set by
 * App\Support\Tenancy\CurrentTenant::withoutRls() / AllowPreTenantLookups.
 *
 * Without app.company_id and without app.rls_bypass the policies still hide
 * every row, exactly as before.
 */
return new class extends Migration
{
    private const TENANT = "company_id = NULLIF(current_setting('app.company_id', true), '')::uuid";

    private const BYPASS = "current_setting('app.rls_bypass', true) = 'on'";

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tenantPolicies() as $policy) {
            $this->recreate($policy->tablename, $policy->policyname, '('.self::TENANT.') OR ('.self::BYPASS.')');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tenantPolicies() as $policy) {
            $this->recreate($policy->tablename, $policy->policyname, self::TENANT);
        }
    }

    /** @return list<object{tablename: string, policyname: string}> */
    private function tenantPolicies(): array
    {
        /** @var list<object{tablename: string, policyname: string}> $rows */
        $rows = DB::select(<<<'SQL'
            SELECT tablename, policyname
            FROM pg_policies
            WHERE schemaname = 'public'
              AND (policyname = 'tenant_isolation' OR policyname LIKE '%\_tenant_isolation')
            ORDER BY tablename
        SQL);

        return $rows;
    }

    private function recreate(string $table, string $policy, string $expression): void
    {
        DB::statement(sprintf('DROP POLICY IF EXISTS %s ON %s', $policy, $table));
        DB::statement(sprintf(
            'CREATE POLICY %s ON %s USING (%s) WITH CHECK (%s)',
            $policy,
            $table,
            $expression,
            $expression,
        ));
    }
};
