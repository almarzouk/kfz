<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                CREATE TABLE audit_logs (
                    id uuid NOT NULL,
                    company_id uuid,
                    actor_type text NOT NULL,
                    actor_id uuid,
                    impersonator_id uuid,
                    action text NOT NULL,
                    subject_type text,
                    subject_id uuid,
                    changes jsonb,
                    ip inet,
                    user_agent text,
                    created_at timestamptz NOT NULL,
                    PRIMARY KEY (id, created_at)
                ) PARTITION BY RANGE (created_at)
            SQL);

            $this->createMonthlyPartition(now()->startOfMonth());
            $this->createMonthlyPartition(now()->addMonth()->startOfMonth());

            return;
        }

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id');
            $table->uuid('company_id')->nullable();
            $table->string('actor_type');
            $table->uuid('actor_id')->nullable();
            $table->uuid('impersonator_id')->nullable();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->uuid('subject_id')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at');

            $table->primary(['id', 'created_at']);
            $table->index(['company_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }

    private function createMonthlyPartition(Carbon $month): void
    {
        $partition = 'audit_logs_'.$month->format('Y_m');
        $from = $month->toDateString();
        $to = $month->copy()->addMonth()->toDateString();

        DB::statement(<<<SQL
            CREATE TABLE IF NOT EXISTS {$partition}
            PARTITION OF audit_logs
            FOR VALUES FROM ('{$from}') TO ('{$to}')
        SQL);
    }
};
