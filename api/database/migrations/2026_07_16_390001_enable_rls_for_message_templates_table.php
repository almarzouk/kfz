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

        DB::statement('ALTER TABLE message_templates ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE message_templates FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON message_templates');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON message_templates
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON message_templates');
        DB::statement('ALTER TABLE message_templates NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE message_templates DISABLE ROW LEVEL SECURITY');
    }
};
