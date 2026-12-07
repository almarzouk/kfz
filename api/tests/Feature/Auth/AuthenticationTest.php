<?php

use App\Models\Company;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;

test('login sets session cookie and allows protected route', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Password123!'),
    ]);

    $this->sanctumCsrf()
        ->withHeaders(['Origin' => 'http://localhost:3000'])
        ->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);

    $this->getJson('/api/v1/auth/session')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});

test('protected route returns 401 when unauthenticated', function () {
    $this->getJson('/api/v1/auth/session')->assertUnauthorized();
});

test('unauthenticated api request returns problem json instead of login redirect', function () {
    $this->get('/api/v1/datev/export?year=2026&month=1', [
        'Accept' => 'text/html,application/xhtml+xml',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('title', 'Unauthenticated');
});

test('auth bootstrap returns 200 when logged out', function () {
    $this->getJson('/api/v1/auth/bootstrap')
        ->assertOk()
        ->assertJsonPath('data.authenticated', false);
});

test('auth bootstrap returns me payload when logged in', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Password123!'),
    ]);

    $this->sanctumCsrf()
        ->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ])
        ->assertOk();

    $this->getJson('/api/v1/auth/bootstrap')
        ->assertOk()
        ->assertJsonPath('data.authenticated', true)
        ->assertJsonPath('data.user.email', $user->email);
});

test('login lockout after ten failed attempts', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Password123!'),
    ]);

    for ($i = 0; $i < 10; $i++) {
        $this->sanctumCsrf()->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnprocessable();
    }

    $this->sanctumCsrf()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertStatus(429);
});

test('password reset notification can be sent', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('password can be reset with valid token', function () {
    $user = User::factory()->create();

    $token = Password::createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'email' => $user->email,
        'token' => $token,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertOk();

    $this->sanctumCsrf()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'NewPassword123!',
    ])->assertOk();
});

test('invited user can complete setup', function () {
    $factory = UserInvitation::factory();
    $invitation = $factory->create();
    $token = $factory->plainToken;

    $this->getJson("/api/v1/auth/invitation/{$token}")
        ->assertOk()
        ->assertJsonPath('data.email', $invitation->email);

    $this->postJson("/api/v1/auth/invitation/{$token}/accept", [
        'password' => 'Welcome123!Xy',
        'password_confirmation' => 'Welcome123!Xy',
    ])->assertCreated();

    expect(User::query()->where('email', $invitation->email)->exists())->toBeTrue();
});

test('totp is required when enabled', function () {
    $secret = 'JBSWY3DPEHPK3PXP';
    $user = User::factory()->withTotp($secret)->create([
        'password' => Hash::make('Password123!'),
    ]);

    $this->sanctumCsrf()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ])->assertUnprocessable();

    $code = (new Google2FA)->getCurrentOtp($secret);

    $this->sanctumCsrf()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password123!',
        'totp_code' => $code,
    ])->assertOk();
});

test('cors allows credentials from localhost 3000', function () {
    $this->withoutMiddleware(ValidateCsrfToken::class);

    $response = $this->withHeaders(['Origin' => 'http://localhost:3000'])
        ->getJson('/api/v1/health');

    $response
        ->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});

test('logout clears session', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Password123!'),
    ]);

    $this->sanctumCsrf()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ])->assertOk();

    $this->withHeaders(['Origin' => 'http://localhost:3000'])
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    $this->withHeaders(['Origin' => 'http://localhost:3000'])
        ->getJson('/api/v1/auth/session')
        ->assertUnauthorized();
});

test('suspended tenant cannot login', function () {
    $company = Company::factory()->create(['billing_status' => 'suspended']);
    $user = User::factory()->create([
        'company_id' => $company->id,
        'password' => Hash::make('Password123!'),
    ]);

    $this->sanctumCsrf()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'Password123!',
    ])->assertStatus(423);
});
