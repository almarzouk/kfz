<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_counters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->string('counter_key');
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'counter_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_counters');
    }
};
