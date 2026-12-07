<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('e_invoice_format')->default('none')->after('preferred_channel');
            $table->string('leitweg_id')->nullable()->after('e_invoice_format');
            $table->string('vat_id')->nullable()->after('leitweg_id');
            $table->string('debitor_account')->nullable()->after('vat_id');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn(['e_invoice_format', 'leitweg_id', 'vat_id', 'debitor_account']);
        });
    }
};
