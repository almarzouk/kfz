<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_order_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('type');
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('qty', 10, 2)->default(1);
            $table->string('unit')->default('Stk');
            $table->bigInteger('unit_price_cents')->default(0);
            $table->decimal('vat_rate', 4, 2)->default(19.00);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->unsignedInteger('labor_minutes_est')->nullable();
            $table->unsignedInteger('labor_minutes_actual')->nullable();
            $table->string('approval_status')->default('not_required');
            $table->timestampTz('approved_at')->nullable();
            $table->json('approval_meta')->nullable();
            $table->timestamps();

            $table->unique(['work_order_id', 'position']);
            $table->index(['company_id', 'work_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_items');
    }
};
