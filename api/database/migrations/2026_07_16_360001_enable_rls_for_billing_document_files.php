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

        DB::statement('ALTER TABLE billing_document_files ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE billing_document_files FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON billing_document_files');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON billing_document_files
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON billing_document_files');
        DB::statement('ALTER TABLE billing_document_files NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE billing_document_files DISABLE ROW LEVEL SECURITY');
    }
};
