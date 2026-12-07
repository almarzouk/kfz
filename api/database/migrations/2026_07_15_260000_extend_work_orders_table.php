<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->string('priority')->default('normal')->after('status');
            $table->string('source')->default('manual')->after('priority');
            $table->timestampTz('scheduled_at')->nullable()->after('source');
            $table->timestampTz('due_at')->nullable()->after('scheduled_at');
            $table->timestampTz('completed_at')->nullable()->after('due_at');
            $table->text('customer_wishes')->nullable()->after('completed_at');
            $table->text('internal_notes')->nullable()->after('customer_wishes');
            $table->json('totals')->nullable()->after('internal_notes');
            $table->foreignUuid('created_by')->nullable()->after('totals')->constrained('users')->nullOnDelete();

            $table->index(['company_id', 'status', 'scheduled_at'], 'work_orders_board');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table): void {
            $table->dropIndex('work_orders_board');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn([
                'priority',
                'source',
                'scheduled_at',
                'due_at',
                'completed_at',
                'customer_wishes',
                'internal_notes',
                'totals',
            ]);
        });
    }
};
