<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql' || ! Schema::hasTable('tenant_counters')) {
            return;
        }

        DB::statement('ALTER TABLE tenant_counters ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE tenant_counters FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON tenant_counters');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON tenant_counters
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql' || ! Schema::hasTable('tenant_counters')) {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON tenant_counters');
        DB::statement('ALTER TABLE tenant_counters NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE tenant_counters DISABLE ROW LEVEL SECURITY');
    }
};
