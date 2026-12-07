<?php

use App\Models\Company;
use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

test('create-admins command creates the admin and the read-only demo admin', function () {
    config([
        'platform_admin.admin.email' => 'Owner@Example.com',
        'platform_admin.admin.password' => 'Configured-Passw0rd',
        'platform_admin.demo.password' => null,
    ]);

    $this->artisan('platform:create-admins')
        ->expectsOutputToContain('Created owner@example.com')
        ->expectsOutputToContain('KFZ_DEMO_ADMIN_PASSWORD is empty. Generated password for demo-admin@kfz.example')
        ->assertSuccessful();

    $admin = PlatformAdmin::query()->where('email', 'owner@example.com')->firstOrFail();
    $demo = PlatformAdmin::query()->where('email', 'demo-admin@kfz.example')->firstOrFail();

    expect($admin->is_demo)->toBeFalse()
        ->and(Hash::check('Configured-Passw0rd', $admin->getAuthPassword()))->toBeTrue()
        ->and($demo->is_demo)->toBeTrue();

    $demoHash = $demo->getAuthPassword();

    // Idempotent; an empty password variable leaves an existing password alone.
    $this->artisan('platform:create-admins')->assertSuccessful();

    expect(PlatformAdmin::query()->count())->toBe(2)
        ->and($demo->refresh()->getAuthPassword())->toBe($demoHash);
});

test('create-admins command skips the admin without an e-mail', function () {
    config(['platform_admin.admin.email' => null, 'platform_admin.demo.password' => 'Demo-Passw0rd-1']);

    $this->artisan('platform:create-admins')
        ->expectsOutputToContain('KFZ_PLATFORM_ADMIN_EMAIL is empty')
        ->assertSuccessful();

    expect(PlatformAdmin::query()->pluck('email')->all())->toBe(['demo-admin@kfz.example']);
});

test('overview reports workshop, user and signup kpis', function () {
    Company::factory()->count(2)->create();
    $suspended = Company::factory()->create(['billing_status' => 'suspended', 'suspended_at' => now()]);
    User::factory()->create(['company_id' => $suspended->id, 'last_login_at' => now()->subDay()]);
    User::factory()->create(['company_id' => $suspended->id, 'disabled_at' => now()]);

    actingAsPlatformAdmin();

    $response = $this->getJson('/api/v1/admin/overview')
        ->assertOk()
        ->assertJsonPath('data.workshops.total', 3)
        ->assertJsonPath('data.workshops.trialing', 2)
        ->assertJsonPath('data.workshops.suspended', 1)
        ->assertJsonPath('data.users.total', 2)
        ->assertJsonPath('data.users.active', 1)
        ->assertJsonPath('data.users.locked', 1)
        ->assertJsonPath('data.work_orders_30d', 0)
        ->assertJsonPath('data.billed_revenue_30d_cents', 0);

    $signups = $response->json('data.signups_per_week');
    expect($signups)->toHaveCount(12)
        ->and(array_sum(array_column($signups, 'count')))->toBe(3)
        ->and(collect($response->json('data.plan_distribution'))->firstWhere('plan_key', 'starter')['count'])->toBe(3);
});

test('workshop list is searchable and filterable', function () {
    Company::factory()->create(['name' => 'Autohaus Nord']);
    Company::factory()->create(['name' => 'Reifen Süd', 'billing_status' => 'suspended', 'suspended_at' => now()]);

    actingAsPlatformAdmin();

    $this->getJson('/api/v1/admin/workshops?search=nord')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'Autohaus Nord');

    $this->getJson('/api/v1/admin/workshops?status=suspended')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'Reifen Süd');

    $this->getJson('/api/v1/admin/workshops?status=bogus')->assertUnprocessable();
});

test('workshop detail shows users with roles, counts and features', function () {
    ['companyA' => $company, 'userA' => $user] = createTenantPair();
    seedTenantRoles($company);
    assignTenantRole($user, 'manager');

    actingAsPlatformAdmin();

    $response = $this->getJson("/api/v1/admin/workshops/{$company->id}")
        ->assertOk()
        ->assertJsonPath('data.name', 'Tenant A')
        ->assertJsonPath('data.counts.users', 1)
        ->assertJsonPath('data.counts.customers', 0)
        ->assertJsonPath('data.users.0.email', $user->email)
        ->assertJsonPath('data.users.0.roles', ['manager']);

    expect(collect($response->json('data.features'))->pluck('key'))->toContain('tire_hotel');
});

test('users list spans tenants and filters by workshop and status', function () {
    ['companyA' => $companyA, 'userA' => $userA, 'userB' => $userB] = createTenantPair();
    $userB->forceFill(['disabled_at' => now()])->save();

    actingAsPlatformAdmin();

    $this->getJson('/api/v1/admin/users')->assertOk()->assertJsonPath('meta.total', 2);
    $this->getJson("/api/v1/admin/users?company_id={$companyA->id}")
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $userA->id)
        ->assertJsonPath('data.0.company.name', 'Tenant A');
    $this->getJson('/api/v1/admin/users?status=locked')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $userB->id);
    $this->getJson('/api/v1/admin/users?search='.urlencode($userA->email))
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

test('plans list prices, features and workshop counts; subscriptions list per workshop', function () {
    Company::factory()->create(['name' => 'Werkstatt Jahr', 'billing_cycle' => 'yearly']);

    actingAsPlatformAdmin();

    $plans = $this->getJson('/api/v1/admin/plans')->assertOk()->json('data');
    $starter = collect($plans)->firstWhere('key', 'starter');

    expect($plans)->toHaveCount(3)
        ->and($starter['workshops_count'])->toBe(1)
        ->and($starter['price_monthly_cents'])->toBeGreaterThan(0)
        ->and($starter['features'])->not->toBeEmpty();

    $this->getJson('/api/v1/admin/subscriptions?search=jahr')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.plan.key', 'starter')
        ->assertJsonPath('data.0.billing_cycle', 'yearly');
});

test('system health reports every probe and never fakes the backup time', function () {
    Http::fake(['*/health' => Http::response(['status' => 'up'])]);
    config(['platform_admin.backup_status_file' => null]);

    actingAsPlatformAdmin();

    $this->getJson('/api/v1/admin/system-health')
        ->assertOk()
        ->assertJsonPath('data.database.status', 'ok')
        ->assertJsonPath('data.gotenberg.status', 'ok')
        ->assertJsonPath('data.queue.failed_jobs', 0)
        ->assertJsonPath('data.backup.status', 'unavailable')
        ->assertJsonPath('data.backup.last_backup_at', null)
        ->assertJsonStructure(['data' => ['redis' => ['status'], 'disk' => ['free_bytes', 'total_bytes'], 'scheduler' => ['status']]]);
});

test('system health reads the backup status file when provided', function () {
    Http::fake(['*' => Http::response('', 503)]);
    $file = tempnam(sys_get_temp_dir(), 'kfz-backup');
    file_put_contents($file, now()->subHours(3)->toIso8601String());
    config(['platform_admin.backup_status_file' => $file]);

    actingAsPlatformAdmin();

    $this->getJson('/api/v1/admin/system-health')
        ->assertOk()
        ->assertJsonPath('data.gotenberg.status', 'error')
        ->assertJsonPath('data.backup.status', 'ok');

    unlink($file);
});

test('sms outbox shows an empty state without an outbox table', function () {
    actingAsPlatformAdmin();

    $this->getJson('/api/v1/admin/sms-outbox')
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta.available', false);
});

test('sms outbox lists a demo outbox table when it exists', function () {
    Schema::create('demo_sms_outbox', function (Blueprint $table): void {
        $table->uuid('id')->primary();
        $table->uuid('company_id')->nullable();
        $table->string('to');
        $table->text('body');
        $table->timestamps();
    });

    $company = Company::factory()->create(['name' => 'SMS Werkstatt']);
    DB::table('demo_sms_outbox')->insert([
        'id' => (string) Str::uuid7(),
        'company_id' => $company->id,
        'to' => '+491701234567',
        'body' => 'Ihr Fahrzeug ist fertig.',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    actingAsPlatformAdmin();

    $this->getJson('/api/v1/admin/sms-outbox')
        ->assertOk()
        ->assertJsonPath('meta.available', true)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.recipient', '+491701234567')
        ->assertJsonPath('data.0.body', 'Ihr Fahrzeug ist fertig.')
        ->assertJsonPath('data.0.company_name', 'SMS Werkstatt');
});
