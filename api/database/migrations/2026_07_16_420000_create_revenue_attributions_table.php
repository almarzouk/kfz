<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenue_attributions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('source_type');
            $table->uuid('source_id');
            $table->foreignUuid('billing_document_id')->constrained('billing_documents')->cascadeOnDelete();
            $table->foreignUuid('rule_id')->nullable()->constrained('automation_rules')->nullOnDelete();
            $table->bigInteger('amount_cents');
            $table->timestamps();

            $table->unique(['billing_document_id', 'source_type', 'source_id'], 'revenue_attributions_unique');
            $table->index(['company_id', 'source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenue_attributions');
    }
};
