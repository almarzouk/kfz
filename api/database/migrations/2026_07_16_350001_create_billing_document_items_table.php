<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_document_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('document_id')->constrained('billing_documents')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('type');
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('qty', 10, 2)->default(1);
            $table->string('unit')->default('Stk');
            $table->bigInteger('unit_price_cents')->default(0);
            $table->decimal('vat_rate', 4, 2)->default(19.00);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->foreignUuid('source_item_id')->nullable()->constrained('work_order_items')->nullOnDelete();
            $table->timestampTz('created_at')->nullable();

            $table->unique(['document_id', 'position']);
            $table->index(['company_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_document_items');
    }
};
