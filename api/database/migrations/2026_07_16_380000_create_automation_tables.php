<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automation_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('recipe_key')->nullable();
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->json('trigger');
            $table->json('conditions')->default('[]');
            $table->json('steps');
            $table->json('goal')->nullable();
            $table->json('channel_policy')->nullable();
            $table->unsignedInteger('attribution_days')->default(30);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
            $table->index(['company_id', 'recipe_key']);
        });

        Schema::create('automation_occurrences', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('rule_id')->constrained('automation_rules')->cascadeOnDelete();
            $table->unsignedInteger('rule_version');
            $table->string('subject_type');
            $table->uuid('subject_id');
            $table->string('occurrence_key');
            $table->date('anchor_date');
            $table->string('status')->default('active');
            $table->foreignUuid('converted_appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->bigInteger('attributed_revenue_cents')->nullable();
            $table->timestamps();

            $table->unique(['rule_id', 'subject_type', 'subject_id', 'occurrence_key'], 'automation_occurrences_unique');
            $table->index(['company_id', 'status']);
        });

        Schema::create('automation_executions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('occurrence_id')->constrained('automation_occurrences')->cascadeOnDelete();
            $table->unsignedInteger('step_index');
            $table->string('action');
            $table->json('params')->nullable();
            $table->timestampTz('planned_at');
            $table->string('status')->default('planned');
            $table->string('status_reason')->nullable();
            $table->timestampTz('executed_at')->nullable();
            $table->uuid('communication_id')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamps();

            $table->unique(['occurrence_id', 'step_index']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE INDEX automation_due ON automation_executions (planned_at) WHERE status = 'planned'",
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_executions');
        Schema::dropIfExists('automation_occurrences');
        Schema::dropIfExists('automation_rules');
    }
};
