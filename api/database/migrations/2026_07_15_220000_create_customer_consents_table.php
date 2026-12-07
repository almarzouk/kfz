<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_consents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('channel');
            $table->boolean('granted');
            $table->string('source');
            $table->text('proof')->nullable();
            $table->string('changed_by_type')->nullable();
            $table->uuid('changed_by_id')->nullable();
            $table->timestamp('created_at');

            $table->index(['company_id', 'customer_id', 'channel', 'created_at']);
            $table->unique(['customer_id', 'channel', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_consents');
    }
};
