<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql' || ! Schema::hasTable('usage_metrics')) {
            return;
        }

        DB::statement('ALTER TABLE usage_metrics ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE usage_metrics FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON usage_metrics');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON usage_metrics
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql' || ! Schema::hasTable('usage_metrics')) {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON usage_metrics');
        DB::statement('ALTER TABLE usage_metrics NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE usage_metrics DISABLE ROW LEVEL SECURITY');
    }
};
