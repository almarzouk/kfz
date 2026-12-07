<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('kind')->default('lift');
            $table->unsignedInteger('capacity')->default(1);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestampsTz();

            $table->index(['company_id', 'active', 'sort']);
        });

        Schema::create('appointments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignUuid('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->string('title')->nullable();
            $table->string('service_type')->nullable();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->foreignUuid('resource_id')->nullable()->constrained('resources')->nullOnDelete();
            $table->foreignUuid('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('geplant');
            $table->string('source')->default('manual');
            $table->uuid('automation_occurrence_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'starts_at']);
            $table->index(['company_id', 'resource_id', 'starts_at']);
            $table->index(['company_id', 'status', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('resources');
    }
};
