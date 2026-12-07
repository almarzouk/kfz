<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kba_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('hsn', 4);
            $table->string('tsn', 3);
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('variant')->nullable();
            $table->string('fuel_type')->nullable();
            $table->unsignedSmallInteger('power_kw')->nullable();
            $table->string('engine_code')->nullable();
            $table->timestamps();

            $table->unique(['hsn', 'tsn']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kba_types');
    }
};
