<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('employment_start')->nullable();
            $table->decimal('weekly_hours', 4, 1)->nullable();
            $table->unsignedBigInteger('hourly_cost_cents')->nullable();
            $table->unsignedBigInteger('hourly_bill_cents')->nullable();
            $table->string('kiosk_pin_hash')->nullable();
            $table->string('badge_token', 22)->nullable()->unique();
            $table->string('color', 16)->nullable();
            $table->boolean('active')->default(true);
            $table->timestampsTz();

            $table->index(['company_id', 'active']);
        });

        Schema::create('employee_qualifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->string('type');
            $table->string('label');
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->uuid('document_media_id')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'employee_id']);
            $table->index(['company_id', 'expires_at']);
        });

        Schema::create('availabilities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignUuid('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->string('kind');
            $table->jsonb('pattern')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestampsTz();

            $table->index(['company_id', 'starts_on', 'ends_on']);
            $table->index(['company_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availabilities');
        Schema::dropIfExists('employee_qualifications');
        Schema::dropIfExists('employee_profiles');
    }
};
