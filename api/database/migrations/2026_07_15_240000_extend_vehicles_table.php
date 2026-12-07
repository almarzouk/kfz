<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('hsn', 4)->nullable()->after('vin');
            $table->string('tsn', 3)->nullable()->after('hsn');
            $table->string('variant')->nullable()->after('model');
            $table->date('first_registration')->nullable()->after('variant');
            $table->string('fuel_type')->nullable()->after('first_registration');
            $table->string('engine_code')->nullable()->after('fuel_type');
            $table->unsignedSmallInteger('power_kw')->nullable()->after('engine_code');
            $table->string('transmission')->nullable()->after('power_kw');
            $table->string('color')->nullable()->after('transmission');
            $table->date('next_hu_at')->nullable()->after('color');
            $table->string('tire_size_front')->nullable()->after('next_hu_at');
            $table->string('tire_size_rear')->nullable()->after('tire_size_front');
            $table->string('oil_spec')->nullable()->after('tire_size_rear');
            $table->date('battery_installed_at')->nullable()->after('oil_spec');
            $table->text('notes')->nullable()->after('battery_installed_at');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn([
                'hsn',
                'tsn',
                'variant',
                'first_registration',
                'fuel_type',
                'engine_code',
                'power_kw',
                'transmission',
                'color',
                'next_hu_at',
                'tire_size_front',
                'tire_size_rear',
                'oil_spec',
                'battery_installed_at',
                'notes',
            ]);
        });
    }
};
