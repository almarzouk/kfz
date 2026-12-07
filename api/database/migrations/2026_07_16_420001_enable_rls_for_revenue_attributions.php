<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE revenue_attributions ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE revenue_attributions FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS revenue_attributions_tenant_isolation ON revenue_attributions');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON revenue_attributions');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON revenue_attributions
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON revenue_attributions');
        DB::statement('DROP POLICY IF EXISTS revenue_attributions_tenant_isolation ON revenue_attributions');
        DB::statement('ALTER TABLE revenue_attributions DISABLE ROW LEVEL SECURITY');
    }
};
