<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_counters', function (Blueprint $table): void {
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('type');
            $table->unsignedInteger('year');
            $table->unsignedInteger('counter')->default(0);

            $table->primary(['company_id', 'type', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_counters');
    }
};
