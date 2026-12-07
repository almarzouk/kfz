<?php

use App\Models\Company;
use App\Models\Customer;
use App\Models\PortalAccount;
use App\Models\PortalDeletionRequest;
use App\Models\User;

test('owner can export tenant gdpr zip', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));

    $response = $this->actingAs($user)
        ->post('/api/v1/settings/gdpr/export')
        ->assertOk()
        ->assertHeader('content-type', 'application/zip');

    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    expect($zip->locateName('export.json'))->not->toBeFalse()
        ->and($zip->locateName('README.txt'))->not->toBeFalse();

    $payload = json_decode($zip->getFromName('export.json'), true, flags: JSON_THROW_ON_ERROR);
    $zip->close();

    expect($payload['company']['id'])->toBe($company->id)
        ->and($payload['counts']['customers'])->toBeGreaterThan(0);
});

test('the owner can process a portal deletion request', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
    ]));
    $account = withTenant($company, fn () => PortalAccount::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]));

    $request = withTenant($company, fn () => PortalDeletionRequest::query()->create([
        'company_id' => $company->id,
        'portal_account_id' => $account->id,
        'customer_id' => $customer->id,
        'status' => PortalDeletionRequest::STATUS_PENDING,
        'requested_at' => now(),
    ]));

    $this->actingAs($user)
        ->getJson('/api/v1/settings/gdpr/deletion-requests')
        ->assertOk()
        ->assertJsonPath('data.0.id', $request->id);

    $this->actingAs($user)
        ->postJson("/api/v1/settings/gdpr/deletion-requests/{$request->id}/process")
        ->assertOk();

    expect($customer->fresh()->anonymized_at)->not->toBeNull();
});

test('only the owner can process a portal deletion request', function (string $role) {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
    ]));
    $account = withTenant($company, fn () => PortalAccount::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]));
    $request = withTenant($company, fn () => PortalDeletionRequest::query()->create([
        'company_id' => $company->id,
        'portal_account_id' => $account->id,
        'customer_id' => $customer->id,
        'status' => PortalDeletionRequest::STATUS_PENDING,
        'requested_at' => now(),
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/settings/gdpr/deletion-requests/{$request->id}/process")
        ->assertForbidden();

    expect($customer->fresh()->anonymized_at)->toBeNull()
        ->and($request->fresh()->status)->toBe(PortalDeletionRequest::STATUS_PENDING);
})->with(['manager', 'service_advisor', 'office', 'mechanic']);

test('the owner can anonymize a customer directly', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, 'owner');

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/customers/{$customer->id}/gdpr/anonymize")
        ->assertOk()
        ->assertJsonPath('data.customer_id', $customer->id);

    expect($customer->fresh()->anonymized_at)->not->toBeNull();
});

test('only the owner can anonymize a customer directly', function (string $role) {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'keep@example.com',
    ]));

    $this->actingAs($user)
        ->postJson("/api/v1/customers/{$customer->id}/gdpr/anonymize")
        ->assertForbidden();

    $fresh = $customer->fresh();
    expect($fresh->anonymized_at)->toBeNull()
        ->and($fresh->email)->toBe('keep@example.com');
})->with(['manager', 'service_advisor', 'office', 'mechanic']);
