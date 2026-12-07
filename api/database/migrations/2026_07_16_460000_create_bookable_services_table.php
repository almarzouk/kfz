<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookable_services', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('service_type')->nullable();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('buffer_minutes')->default(0);
            $table->unsignedInteger('lead_time_hours')->default(24);
            $table->string('resource_kind')->nullable();
            $table->unsignedInteger('price_display_cents')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestampsTz();

            $table->index(['company_id', 'active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookable_services');
    }
};
