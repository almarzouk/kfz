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

        DB::statement('ALTER TABLE customer_imports ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE customer_imports FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON customer_imports');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON customer_imports
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON customer_imports');
        DB::statement('ALTER TABLE customer_imports NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE customer_imports DISABLE ROW LEVEL SECURITY');
    }
};
