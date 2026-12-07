<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_document_files', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('document_id')->constrained('billing_documents')->cascadeOnDelete();
            $table->string('kind')->default('pdf');
            $table->string('disk');
            $table->string('path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->timestampTz('created_at')->nullable();

            $table->unique(['document_id', 'kind']);
            $table->index(['company_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_document_files');
    }
};
