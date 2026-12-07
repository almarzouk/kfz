<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('me endpoint returns bootstrap payload', function () {
    $user = User::factory()->create([
        'password' => Hash::make('Password123!'),
        'locale' => 'de',
    ]);

    $this->actingAs($user);

    $response = $this->getJson('/api/v1/me');

    $response->assertOk()->assertJsonStructure([
        'data' => [
            'user' => ['id', 'name', 'email', 'locale'],
            'company' => ['id', 'name', 'slug', 'billing_status'],
            'permissions',
            'features',
            'limits' => ['users', 'automation_sends', 'ai_actions', 'locations', 'storage_gb'],
            'running_timer',
        ],
    ]);

    expect($response->json('data.user.email'))->toBe($user->email);
    expect($response->json('data.running_timer'))->toBeNull();
});

test('me payload matches snapshot', function () {
    $company = Company::factory()->create([
        'name' => 'Musterwerkstatt Meyer',
        'slug' => 'meyer',
        'billing_status' => 'trialing',
    ]);

    $user = User::factory()->create([
        'company_id' => $company->id,
        'name' => 'Max Meyer',
        'email' => 'max@meyer.example',
        'locale' => 'de',
    ]);

    seedTenantRoles($company);
    assignTenantRole($user, 'owner');

    $this->actingAs($user);

    $response = $this->getJson('/api/v1/me')->assertOk();

    $payload = $response->json('data');
    unset($payload['user']['id'], $payload['company']['id'], $payload['company']['trial_ends_at']);

    expect($payload)->toMatchSnapshot();
});

test('me returns 401 when unauthenticated', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});

test('me returns 423 for suspended tenant', function () {
    $company = Company::factory()->create(['billing_status' => 'suspended']);
    $user = User::factory()->create(['company_id' => $company->id]);

    $this->actingAs($user);

    $this->getJson('/api/v1/me')
        ->assertStatus(423)
        ->assertHeader('Content-Type', 'application/problem+json');
});
