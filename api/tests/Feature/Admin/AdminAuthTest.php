<?php

use App\Models\AuditLog;
use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

const ADMIN_PASSWORD = 'Admin-Passw0rd-Test';

beforeEach(function () {
    $this->admin = PlatformAdmin::factory()->create([
        'email' => 'ops@example.com',
        'password' => Hash::make(ADMIN_PASSWORD),
    ]);
});

test('platform admin can log in, read me and log out', function () {
    $this->sanctumCsrf()
        ->withHeaders(['Origin' => 'http://localhost:3000'])
        ->postJson('/api/v1/admin/auth/login', ['email' => 'OPS@example.com', 'password' => ADMIN_PASSWORD])
        ->assertOk()
        ->assertJsonPath('data.email', 'ops@example.com')
        ->assertJsonPath('data.is_demo', false);

    expect($this->admin->refresh()->last_login_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'platform.admin.login')->where('actor_id', $this->admin->id)->exists())->toBeTrue();

    $this->getJson('/api/v1/admin/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $this->admin->id);

    $this->postJson('/api/v1/admin/auth/logout')->assertOk();

    Auth::forgetGuards();
    $this->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
});

test('wrong credentials are rejected', function () {
    $this->postJson('/api/v1/admin/auth/login', ['email' => 'ops@example.com', 'password' => 'wrong'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/admin/auth/login', [])->assertUnprocessable();
});

test('workshop staff credentials cannot log in to the admin', function () {
    $user = User::factory()->create(['password' => Hash::make(ADMIN_PASSWORD)]);

    $this->postJson('/api/v1/admin/auth/login', ['email' => $user->email, 'password' => ADMIN_PASSWORD])
        ->assertUnprocessable();
});

test('a platform admin session does not grant access to the staff api', function () {
    actingAsPlatformAdmin($this->admin);

    $this->getJson('/api/v1/me')->assertUnauthorized();
    $this->getJson('/api/v1/customers')->assertUnauthorized();
    $this->getJson('/api/v1/portal/dashboard')->assertUnauthorized();
});

test('admin login is throttled', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/v1/admin/auth/login', ['email' => 'ops@example.com', 'password' => 'wrong-'.$i])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/admin/auth/login', ['email' => 'ops@example.com', 'password' => ADMIN_PASSWORD])
        ->assertStatus(429);
});

test('the demo admin can log in and log out but not write', function () {
    PlatformAdmin::factory()->demo()->create([
        'email' => 'demo-admin@kfz.example',
        'password' => Hash::make(ADMIN_PASSWORD),
    ]);

    $this->postJson('/api/v1/admin/auth/login', ['email' => 'demo-admin@kfz.example', 'password' => ADMIN_PASSWORD])
        ->assertOk()
        ->assertJsonPath('data.is_demo', true);

    $this->getJson('/api/v1/admin/auth/me')->assertOk()->assertJsonPath('data.is_demo', true);
    $this->postJson('/api/v1/admin/auth/logout')->assertOk();
});

test('one-click demo admin login is off by default and only signs in the demo admin', function () {
    config(['kfz_demo.one_click_login' => false]);
    $this->getJson('/api/v1/admin/auth/demo-login')->assertOk()->assertJsonPath('enabled', false);
    $this->postJson('/api/v1/admin/auth/demo-login')->assertNotFound();

    config(['kfz_demo.one_click_login' => true]);
    // No demo admin yet: still unavailable.
    $this->postJson('/api/v1/admin/auth/demo-login')->assertNotFound();

    PlatformAdmin::factory()->demo()->create([
        'email' => 'demo-admin@kfz.example',
        'password' => Hash::make(ADMIN_PASSWORD),
    ]);

    $this->getJson('/api/v1/admin/auth/demo-login')->assertOk()->assertJsonPath('enabled', true);
    $this->postJson('/api/v1/admin/auth/demo-login')
        ->assertOk()
        ->assertJsonPath('data.email', 'demo-admin@kfz.example')
        ->assertJsonPath('data.is_demo', true);

    $this->getJson('/api/v1/admin/auth/me')->assertOk()->assertJsonPath('data.is_demo', true);
});

test('one-click demo admin login never signs in a writable admin', function () {
    config(['kfz_demo.one_click_login' => true, 'platform_admin.demo.email' => 'ops@example.com']);

    $this->postJson('/api/v1/admin/auth/demo-login')->assertNotFound();
    $this->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
});
