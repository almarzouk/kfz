<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_schedules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('service_type');
            $table->date('last_done_at')->nullable();
            $table->unsignedInteger('last_done_km')->nullable();
            $table->unsignedInteger('interval_months')->nullable();
            $table->unsignedInteger('interval_km')->nullable();
            $table->date('next_due_at')->nullable();
            $table->unsignedInteger('next_due_km')->nullable();
            $table->decimal('forecast_km_per_day', 6, 2)->nullable();
            $table->string('source')->default('default');
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            $table->unique(['vehicle_id', 'service_type']);
            $table->index(['company_id', 'next_due_at'], 'service_schedules_due');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_schedules');
    }
};
