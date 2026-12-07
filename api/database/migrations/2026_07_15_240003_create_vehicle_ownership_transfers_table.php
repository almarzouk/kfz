<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_ownership_transfers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignUuid('from_customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignUuid('to_customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignUuid('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('transferred_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'vehicle_id', 'transferred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_ownership_transfers');
    }
};
