<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kiosk_stations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('token_hash', 64)->nullable()->unique();
            $table->string('pairing_code_hash', 64)->nullable();
            $table->timestampTz('pairing_expires_at')->nullable();
            $table->timestampTz('paired_at')->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'revoked_at']);
        });

        Schema::create('kiosk_sync_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('station_id')->constrained('kiosk_stations')->cascadeOnDelete();
            $table->string('client_event_id', 64);
            $table->foreignUuid('time_entry_id')->nullable()->constrained('time_entries')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['station_id', 'client_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kiosk_sync_events');
        Schema::dropIfExists('kiosk_stations');
    }
};
