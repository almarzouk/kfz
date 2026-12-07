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

        DB::statement('ALTER TABLE vehicle_documents ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE vehicle_documents FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON vehicle_documents');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON vehicle_documents
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON vehicle_documents');
        DB::statement('ALTER TABLE vehicle_documents NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE vehicle_documents DISABLE ROW LEVEL SECURITY');
    }
};
