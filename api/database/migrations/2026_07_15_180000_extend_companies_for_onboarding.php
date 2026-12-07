<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('name');
            $table->json('address')->nullable()->after('legal_name');
            $table->string('phone')->nullable()->after('address');
            $table->string('email')->nullable()->after('phone');
            $table->string('website')->nullable()->after('email');
            $table->string('tax_number')->nullable()->after('website');
            $table->string('vat_id')->nullable()->after('tax_number');
            $table->boolean('is_kleinunternehmer')->default(false)->after('vat_id');
            $table->json('limits_override')->nullable()->after('settings');
            $table->timestamp('onboarded_at')->nullable()->after('trial_ends_at');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'legal_name',
                'address',
                'phone',
                'email',
                'website',
                'tax_number',
                'vat_id',
                'is_kleinunternehmer',
                'limits_override',
                'onboarded_at',
            ]);
        });
    }
};
