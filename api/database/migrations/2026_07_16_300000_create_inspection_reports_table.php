<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignUuid('performed_by')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('draft');
            $table->unsignedInteger('mileage_km')->nullable();
            $table->unsignedTinyInteger('fuel_level')->nullable();
            $table->json('warning_lights')->nullable();
            $table->json('damages')->default('[]');
            $table->json('checklist')->default('{}');
            $table->boolean('valuables_confirmed')->nullable();
            $table->json('loaner')->nullable();
            $table->text('wishes')->nullable();
            $table->uuid('signature_document_id')->nullable();
            $table->uuid('pdf_document_id')->nullable();
            $table->timestampTz('signed_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'status', 'created_at']);
            $table->index(['company_id', 'vehicle_id']);
            $table->index(['company_id', 'work_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_reports');
    }
};
