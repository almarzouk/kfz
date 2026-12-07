<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->string('stripe_id')->nullable()->index()->after('billing_status');
            $table->string('stripe_subscription_id')->nullable()->index()->after('stripe_id');
            $table->string('pm_type')->nullable()->after('stripe_subscription_id');
            $table->string('pm_last_four', 4)->nullable()->after('pm_type');
            $table->string('billing_cycle')->nullable()->after('pm_last_four');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->dropColumn([
                'stripe_id',
                'stripe_subscription_id',
                'pm_type',
                'pm_last_four',
                'billing_cycle',
            ]);
        });
    }
};
