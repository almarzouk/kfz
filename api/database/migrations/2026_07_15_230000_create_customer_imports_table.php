<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('external_id')->nullable()->after('source');
            $table->index(['company_id', 'external_id']);
        });

        Schema::create('customer_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('file_hash', 64);
            $table->string('status')->default('uploaded');
            $table->json('mapping')->nullable();
            $table->json('stats')->nullable();
            $table->json('dedupe_report')->nullable();
            $table->json('error_rows')->nullable();
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('total_rows')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'file_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_imports');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'external_id']);
            $table->dropColumn('external_id');
        });
    }
};
