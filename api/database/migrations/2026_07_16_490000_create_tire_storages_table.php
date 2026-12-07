<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tire_storages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->string('season');
            $table->json('wheels');
            $table->string('location_code')->nullable();
            $table->bigInteger('fee_cents')->nullable();
            $table->json('photos_media_ids')->nullable();
            $table->string('label_token', 22);
            $table->date('stored_at');
            $table->date('retrieved_at')->nullable();
            $table->timestampsTz();

            $table->unique(['company_id', 'label_token']);
            $table->index(['company_id', 'retrieved_at']);
            $table->index(['company_id', 'location_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tire_storages');
    }
};
