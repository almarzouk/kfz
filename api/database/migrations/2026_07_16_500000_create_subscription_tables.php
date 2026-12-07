<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->bigInteger('price_cents');
            $table->string('interval');
            $table->json('entitlements');
            $table->text('terms')->nullable();
            $table->unsignedInteger('cancellation_notice_days')->default(30);
            $table->boolean('active')->default(true);
            $table->timestampsTz();

            $table->index(['company_id', 'active']);
        });

        Schema::create('customer_subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignUuid('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignUuid('product_id')->constrained('subscription_products')->restrictOnDelete();
            $table->json('product_snapshot');
            $table->string('status')->default('active');
            $table->date('started_at');
            $table->date('current_period_start')->nullable();
            $table->date('current_period_end')->nullable();
            $table->date('cancel_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->json('payment')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'current_period_end']);
        });

        Schema::create('subscription_redemptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('subscription_id')->constrained('customer_subscriptions')->cascadeOnDelete();
            $table->string('entitlement_key');
            $table->foreignUuid('work_order_item_id')->nullable()->constrained('work_order_items')->nullOnDelete();
            $table->date('period_start');
            $table->timestampTz('redeemed_at');

            $table->index(['subscription_id', 'period_start']);
        });

        Schema::create('subscription_period_invoices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('subscription_id')->constrained('customer_subscriptions')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->foreignUuid('billing_document_id')->constrained('billing_documents')->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['subscription_id', 'period_start']);
        });

        Schema::table('work_order_items', function (Blueprint $table): void {
            $table->foreignUuid('subscription_redemption_id')->nullable()->after('part_id')
                ->constrained('subscription_redemptions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('work_order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('subscription_redemption_id');
        });

        Schema::dropIfExists('subscription_period_invoices');
        Schema::dropIfExists('subscription_redemptions');
        Schema::dropIfExists('customer_subscriptions');
        Schema::dropIfExists('subscription_products');
    }
};
