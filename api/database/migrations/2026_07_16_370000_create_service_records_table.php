<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('service_type');
            $table->date('performed_at');
            $table->unsignedInteger('mileage_km')->nullable();
            $table->json('details')->default('{}');
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignUuid('invoice_id')->nullable()->constrained('billing_documents')->nullOnDelete();
            $table->string('source')->default('work_order');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['company_id', 'vehicle_id', 'performed_at'], 'service_records_vehicle');
            $table->index(['company_id', 'service_type', 'performed_at'], 'service_records_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
    }
};
