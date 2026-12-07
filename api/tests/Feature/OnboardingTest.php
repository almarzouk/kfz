<?php

use App\Models\Company;
use App\Models\User;
use App\Models\UserInvitation;

test('onboarding checklist is returned for authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/onboarding')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'required',
                'completed',
                'progress_percent',
                'steps',
                'data',
            ],
        ])
        ->assertJsonPath('data.completed', false)
        ->assertJsonPath('data.progress_percent', 0);
});

test('onboarding steps can be completed and persisted', function () {
    $company = Company::factory()->create([
        'settings' => [
            'onboarding' => [
                'completed' => false,
                'steps' => [],
                'data' => [],
            ],
        ],
    ]);

    $user = User::factory()->create(['company_id' => $company->id]);

    $this->actingAs($user)
        ->patchJson('/api/v1/onboarding', [
            'workshop_data' => [
                'name' => 'Meyer KFZ Service',
                'legal_name' => 'Meyer KFZ Service GmbH',
                'phone' => '+49 123 456789',
                'address' => [
                    'street' => 'Hauptstraße 1',
                    'postal_code' => '49716',
                    'city' => 'Meppen',
                ],
            ],
            'opening_hours' => [
                'mon' => ['08:00', '17:00'],
                'tue' => ['08:00', '17:00'],
                'wed' => ['08:00', '17:00'],
                'thu' => ['08:00', '17:00'],
                'fri' => ['08:00', '17:00'],
                'sat' => null,
                'sun' => null,
            ],
            'tax_number' => [
                'tax_number' => '123/456/78901',
                'vat_id' => 'DE123456789',
                'is_kleinunternehmer' => false,
            ],
            'logo' => ['skipped' => true],
            'invite_team' => ['skipped' => true],
        ])
        ->assertOk()
        ->assertJsonPath('data.progress_percent', 100)
        ->assertJsonPath('data.completed', true);

    $company->refresh();

    expect($company->name)->toBe('Meyer KFZ Service');
    expect($company->tax_number)->toBe('123/456/78901');
    expect($company->onboarded_at)->not->toBeNull();
    expect($company->settings['opening_hours']['mon'] ?? null)->toBe(['08:00', '17:00']);
});

test('invite team step creates invitations', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patchJson('/api/v1/onboarding', [
            'invite_team' => [
                'emails' => ['mechanic@meyer.example', 'office@meyer.example'],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.steps.4.completed', true);

    expect(UserInvitation::withoutCompanyScope()->where('company_id', $user->company_id)->count())->toBe(2);
});

test('me payload includes onboarding summary', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'onboarding' => ['required', 'completed', 'progress_percent', 'steps'],
            ],
        ]);
});
