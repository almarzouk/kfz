<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quote_decision_snapshots', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignUuid('approval_token_id')->nullable()->constrained('approval_tokens')->nullOnDelete();
            $table->jsonb('payload');
            $table->string('content_hash', 64);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['company_id', 'work_order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_decision_snapshots');
    }
};
