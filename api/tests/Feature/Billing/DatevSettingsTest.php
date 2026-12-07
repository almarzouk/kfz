<?php

use App\Models\Company;
use App\Models\User;

test('datev settings can be read and updated by settings manager', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->for($company)->create();
    assignTenantRole($user, 'owner');

    $response = $this->actingAs($user)->getJson('/api/v1/settings/datev');

    $response->assertOk()
        ->assertJsonPath('data.accounts.revenue_19', '8400')
        ->assertJsonPath('data.accounts.bank', '1200');

    $update = $this->actingAs($user)->patchJson('/api/v1/settings/datev', [
        'berater_nr' => '1001',
        'mandant_nr' => '2002',
        'accounts' => [
            'revenue_19' => '8401',
            'revenue_7' => '8301',
            'revenue_0' => '8101',
            'debitor_default' => '10001',
            'bank' => '1201',
            'cash' => '1001',
        ],
    ]);

    $update->assertOk()
        ->assertJsonPath('data.berater_nr', '1001')
        ->assertJsonPath('data.accounts.revenue_19', '8401');

    $company->refresh();
    expect($company->settings['datev']['accounts']['bank'])->toBe('1201');
});

test('datev settings update rejects invalid account numbers', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->for($company)->create();
    assignTenantRole($user, 'owner');

    $this->actingAs($user)->patchJson('/api/v1/settings/datev', [
        'accounts' => [
            'revenue_19' => 'abc',
            'revenue_7' => '8300',
            'revenue_0' => '8100',
            'debitor_default' => '10000',
            'bank' => '1200',
            'cash' => '1000',
        ],
    ])->assertUnprocessable();
});
