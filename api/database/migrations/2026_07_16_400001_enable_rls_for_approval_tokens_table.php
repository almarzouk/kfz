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

        DB::statement('ALTER TABLE approval_tokens ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE approval_tokens FORCE ROW LEVEL SECURITY');
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON approval_tokens');
        DB::statement(<<<'SQL'
            CREATE POLICY tenant_isolation ON approval_tokens
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON approval_tokens');
        DB::statement('ALTER TABLE approval_tokens NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE approval_tokens DISABLE ROW LEVEL SECURITY');
    }
};
