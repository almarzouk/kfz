<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('customer_number')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('delivery_days')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'name']);
        });

        Schema::create('stock_locations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('code');
            $table->string('name')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestampsTz();

            $table->unique(['company_id', 'code']);
        });

        Schema::create('parts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('sku')->nullable();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('manufacturer')->nullable();
            $table->string('oe_number')->nullable();
            $table->json('alt_numbers')->nullable();
            $table->string('ean')->nullable();
            $table->string('unit')->default('Stk');
            $table->decimal('vat_rate', 4, 2)->default(19.00);
            $table->bigInteger('purchase_price_cents')->nullable();
            $table->bigInteger('sale_price_cents')->nullable();
            $table->boolean('is_stocked')->default(true);
            $table->decimal('min_stock', 10, 2)->default(0);
            $table->decimal('target_stock', 10, 2)->nullable();
            $table->foreignUuid('default_location_id')->nullable()->constrained('stock_locations')->nullOnDelete();
            $table->foreignUuid('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('tecdoc_article_id')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('below_minimum_alerted')->default(false);
            $table->timestampTz('deleted_at')->nullable();
            $table->timestampsTz();

            $table->unique(['company_id', 'sku']);
            $table->index(['company_id', 'active']);
            $table->index(['company_id', 'ean']);
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('part_id')->constrained('parts')->cascadeOnDelete();
            $table->foreignUuid('location_id')->constrained('stock_locations')->cascadeOnDelete();
            $table->string('type');
            $table->decimal('qty', 10, 2);
            $table->foreignUuid('work_order_item_id')->nullable()->constrained('work_order_items')->nullOnDelete();
            $table->string('reference')->nullable();
            $table->bigInteger('unit_cost_cents')->nullable();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['company_id', 'part_id', 'created_at']);
        });

        Schema::create('stock_levels', function (Blueprint $table): void {
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('part_id')->constrained('parts')->cascadeOnDelete();
            $table->foreignUuid('location_id')->constrained('stock_locations')->cascadeOnDelete();
            $table->decimal('qty', 10, 2)->default(0);
            $table->timestampTz('updated_at')->useCurrent();

            $table->primary(['part_id', 'location_id']);
        });

        Schema::table('work_order_items', function (Blueprint $table): void {
            $table->foreignUuid('part_id')->nullable()->after('work_order_id')->constrained('parts')->nullOnDelete();
        });

        Schema::table('work_orders', function (Blueprint $table): void {
            $table->timestampTz('stock_consumed_at')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->dropColumn('stock_consumed_at');
        });

        Schema::table('work_order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('part_id');
        });

        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('parts');
        Schema::dropIfExists('stock_locations');
        Schema::dropIfExists('suppliers');
    }
};
