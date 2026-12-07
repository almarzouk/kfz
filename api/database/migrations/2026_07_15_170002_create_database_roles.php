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

        DB::unprepared(<<<'SQL'
            DO $$
            BEGIN
                CREATE ROLE werkstattos_app NOINHERIT;
            EXCEPTION
                WHEN duplicate_object THEN NULL;
            END
            $$;
        SQL);

        DB::unprepared('GRANT USAGE ON SCHEMA public TO werkstattos_app');
        DB::unprepared('GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO werkstattos_app');
        DB::unprepared('GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO werkstattos_app');
        DB::unprepared(
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO werkstattos_app',
        );
        DB::unprepared(
            'ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO werkstattos_app',
        );

        $owner = config('database.connections.pgsql.username', 'werkstattos');
        DB::unprepared("GRANT werkstattos_app TO \"{$owner}\"");
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $owner = config('database.connections.pgsql.username', 'werkstattos');
        DB::unprepared("REVOKE werkstattos_app FROM \"{$owner}\"");
        DB::unprepared('DROP ROLE IF EXISTS werkstattos_app');
    }
};
