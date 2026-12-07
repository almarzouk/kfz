<?php

use App\Models\TenantProbe;
use App\Support\Tenancy\RlsTableRegistry;
use Illuminate\Support\Facades\DB;

test('rls hides tenant rows without app.company_id', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        test()->markTestSkipped('Postgres only');
    }

    ['companyA' => $companyA] = createTenantPair();

    withTenant($companyA, fn () => TenantProbe::factory()->create([
        'company_id' => $companyA->id,
        'label' => 'secret',
    ]));

    $unscopedCount = asAppRole(fn () => DB::table('tenant_probes')->count());

    expect($unscopedCount)->toBe(0);
});

test('rls exposes rows when app.company_id is set', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        test()->markTestSkipped('Postgres only');
    }

    ['companyA' => $companyA] = createTenantPair();

    withTenant($companyA, fn () => TenantProbe::factory()->count(2)->create([
        'company_id' => $companyA->id,
    ]));

    $scopedCount = asAppRole(function () use ($companyA) {
        DB::statement("SELECT set_config('app.company_id', ?, false)", [$companyA->id]);

        return DB::table('tenant_probes')->count();
    });

    expect($scopedCount)->toBe(2);
});

test('every registered tenant table has row level security enabled', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        test()->markTestSkipped('Postgres only');
    }

    foreach (RlsTableRegistry::tenantTables() as $table) {
        $row = DB::selectOne(<<<'SQL'
            SELECT c.relrowsecurity AS rls_enabled, c.relforcerowsecurity AS rls_forced
            FROM pg_class c
            JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = 'public' AND c.relname = ?
        SQL, [$table]);

        expect($row)->not->toBeNull("Table {$table} was not found.");
        expect((bool) $row->rls_enabled)->toBeTrue("RLS is not enabled on {$table}.");
        expect((bool) $row->rls_forced)->toBeTrue("RLS is not forced on {$table}.");

        $policy = DB::selectOne(<<<'SQL'
            SELECT policyname
            FROM pg_policies
            WHERE schemaname = 'public' AND tablename = ? AND policyname = 'tenant_isolation'
        SQL, [$table]);

        expect($policy)->not->toBeNull("Missing tenant_isolation policy on {$table}.");
    }
});
