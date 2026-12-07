<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_documents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('type');
            $table->string('number')->nullable();
            $table->string('status')->default('draft');
            $table->foreignUuid('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignUuid('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->uuid('related_document_id')->nullable();
            $table->json('customer_snapshot')->nullable();
            $table->json('vehicle_snapshot')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('service_date')->nullable();
            $table->date('due_date')->nullable();
            $table->date('valid_until')->nullable();
            $table->json('totals')->default('{}');
            $table->text('payment_terms')->nullable();
            $table->text('footer_text')->nullable();
            $table->unsignedInteger('dunning_level')->default(0);
            $table->bigInteger('dunning_fee_cents')->default(0);
            $table->uuid('pdf_media_id')->nullable();
            $table->uuid('xml_media_id')->nullable();
            $table->string('integrity_hash')->nullable();
            $table->timestampTz('finalized_at')->nullable();
            $table->foreignUuid('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'type', 'number']);
            $table->index(['company_id', 'type', 'status', 'due_date'], 'billing_open');
            $table->index(['company_id', 'work_order_id']);
            $table->index(['company_id', 'customer_id']);
        });

        Schema::table('billing_documents', function (Blueprint $table): void {
            $table->foreign('related_document_id')
                ->references('id')
                ->on('billing_documents')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_documents');
    }
};
