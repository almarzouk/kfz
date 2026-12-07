<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('document_id')->constrained('billing_documents')->cascadeOnDelete();
            $table->string('method');
            $table->bigInteger('amount_cents');
            $table->date('paid_at');
            $table->string('reference')->nullable();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->nullable();

            $table->index(['company_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
