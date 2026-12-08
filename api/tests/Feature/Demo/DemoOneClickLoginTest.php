<?php

use App\Domain\Platform\Demo\DemoWorkshop;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('invoices_archive');
    Storage::fake('documents');

    config([
        'kfz_demo.seed_enabled' => true,
        'kfz_demo.customers' => 5,
        'kfz_demo.readonly.password' => 'Demo-Passw0rd-Test',
        'kfz_demo.accounts.owner.password' => 'Owner-Passw0rd-Test',
    ]);

    app(DemoWorkshop::class)->seed();
});

test('one-click demo login is off by default', function () {
    config(['kfz_demo.one_click_login' => false]);

    $this->getJson('/api/v1/auth/demo-login')->assertOk()->assertJson(['enabled' => false, 'accounts' => []]);
    $this->postJson('/api/v1/auth/demo-login')->assertNotFound();
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

test('one-click demo login signs in the read-only demo user only', function () {
    config(['kfz_demo.one_click_login' => true]);

    $this->getJson('/api/v1/auth/demo-login')->assertOk()->assertJsonPath('enabled', true);

    $this->sanctumCsrf()
        ->withHeaders(['Origin' => 'http://localhost:3000'])
        ->postJson('/api/v1/auth/demo-login', ['email' => config('kfz_demo.accounts.owner.email')])
        ->assertOk()
        ->assertJsonPath('data.email', 'demo@kfz.example')
        ->assertJsonPath('data.is_demo', true);

    $this->getJson('/api/v1/me')->assertOk();

    // Writes stay blocked by the demo guard.
    $this->postJson('/api/v1/customers', ['type' => 'private', 'first_name' => 'A', 'last_name' => 'B'])
        ->assertForbidden()
        ->assertJsonPath('demo_mode', true);
});

test('one-click demo login refuses a demo email that is not flagged read-only', function () {
    config(['kfz_demo.one_click_login' => true]);
    User::withoutCompanyScope()->where('email', 'demo@kfz.example')->update(['is_demo' => false]);

    $this->getJson('/api/v1/auth/demo-login')->assertJsonPath('enabled', false);
    $this->postJson('/api/v1/auth/demo-login')->assertNotFound();
    expect(Auth::guard('web')->check())->toBeFalse();
});

test('one-click demo login is rate limited', function () {
    config(['kfz_demo.one_click_login' => true]);

    // throttle:10,1 (the key switches from IP to user id after the first login).
    $statuses = [];
    for ($i = 0; $i < 12; $i++) {
        $statuses[] = $this->postJson('/api/v1/auth/demo-login')->status();
    }

    expect($statuses)->toContain(429);
});
