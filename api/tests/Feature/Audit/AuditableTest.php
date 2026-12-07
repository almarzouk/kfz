<?php

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use App\Support\Audit\AuditPartitionManager;
use Illuminate\Support\Facades\DB;

test('auditable model writes masked diff on update', function () {
    $company = Company::factory()->create();
    $actor = User::factory()->create([
        'company_id' => $company->id,
        'name' => 'Actor',
    ]);
    $target = User::factory()->create([
        'company_id' => $company->id,
        'name' => 'Before Name',
    ]);

    $this->actingAs($actor);

    withTenant($company, function () use ($target): void {
        $target->update([
            'name' => 'After Name',
            'password' => 'NewPassword123!',
        ]);
    });

    $log = AuditLog::query()
        ->where('subject_id', $target->id)
        ->where('action', 'updated')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe($actor->id)
        ->and($log->changes['before']['name'])->toBe('Before Name')
        ->and($log->changes['after']['name'])->toBe('After Name')
        ->and($log->changes['before']['password'])->toBe('[masked]')
        ->and($log->changes['after']['password'])->toBe('[masked]');
});

test('audit logs are append-only', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create(['company_id' => $company->id]);

    $this->actingAs($user);

    withTenant($company, function () use ($user): void {
        $user->update(['name' => 'Updated Name']);
    });

    $log = AuditLog::query()->first();
    assert($log instanceof AuditLog);

    $log->action = 'tampered';

    expect($log->save())->toBeFalse()
        ->and($log->delete())->toBeFalse();
});

test('audit partition maintain command succeeds', function () {
    $this->artisan('audit:partition-maintain')->assertSuccessful();
});

test('audit partition manager names next month partition', function () {
    $manager = app(AuditPartitionManager::class);
    $nextMonth = now()->addMonth()->startOfMonth();

    expect($manager->partitionNameFor($nextMonth))
        ->toBe('audit_logs_'.$nextMonth->format('Y_m'));
});

test('audit partition is created for next month on postgres', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        test()->markTestSkipped('Postgres only');
    }

    $manager = app(AuditPartitionManager::class);
    $nextMonth = now()->addMonth()->startOfMonth();

    $manager->ensurePartitionFor($nextMonth);

    expect($manager->partitionExists($nextMonth))->toBeTrue();
});
