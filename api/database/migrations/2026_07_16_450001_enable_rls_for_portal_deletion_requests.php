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

        DB::statement('ALTER TABLE portal_deletion_requests ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE portal_deletion_requests FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY portal_deletion_requests_tenant_isolation ON portal_deletion_requests
            USING (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
            WITH CHECK (company_id = NULLIF(current_setting('app.company_id', true), '')::uuid)
        SQL);
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP POLICY IF EXISTS portal_deletion_requests_tenant_isolation ON portal_deletion_requests');
        DB::statement('ALTER TABLE portal_deletion_requests DISABLE ROW LEVEL SECURITY');
    }
};
