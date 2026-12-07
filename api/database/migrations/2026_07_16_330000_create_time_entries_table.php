<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->string('kind');
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignUuid('work_order_item_id')->nullable()->constrained('work_order_items')->nullOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();
            $table->string('source')->default('mobile');
            $table->uuid('adjusted_from_id')->nullable();
            $table->foreignUuid('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('adjustment_note')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'employee_id', 'started_at']);
            $table->index(['company_id', 'work_order_id']);
        });

        Schema::table('time_entries', function (Blueprint $table): void {
            $table->foreign('adjusted_from_id')
                ->references('id')
                ->on('time_entries')
                ->nullOnDelete();
        });

        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement(
                "CREATE UNIQUE INDEX one_running_work_timer ON time_entries (employee_id) WHERE kind = 'work' AND ended_at IS NULL",
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
