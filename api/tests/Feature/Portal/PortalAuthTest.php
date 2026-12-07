<?php

use App\Domain\Portal\Actions\IssuePortalMagicLink;
use App\Mail\PortalMagicLinkMail;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PortalAccount;
use App\Models\PortalToken;
use Illuminate\Support\Facades\Mail;

test('portal magic link exchange creates authenticated portal session', function () {
    Mail::fake();

    $company = Company::factory()->create(['slug' => 'demo-portal']);
    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'portal@example.com',
    ]));

    $link = withTenant($company, fn () => app(IssuePortalMagicLink::class)->execute($customer));

    $this->postJson('/api/v1/portal/auth/exchange', ['token' => $link['token']])
        ->assertOk()
        ->assertJsonPath('data.account.email', 'portal@example.com')
        ->assertJsonPath('data.company.slug', 'demo-portal')
        ->assertJsonPath('data.branding.primary_color', '#2563eb');

    $this->getJson('/api/v1/portal/session')
        ->assertOk()
        ->assertJsonPath('data.authenticated', true);
});

test('cross-tenant portal token cannot be exchanged under another tenant context', function () {
    Mail::fake();

    $companyA = Company::factory()->create(['slug' => 'werkstatt-a']);
    $companyB = Company::factory()->create(['slug' => 'werkstatt-b']);

    $customerA = withTenant($companyA, fn () => Customer::factory()->create([
        'company_id' => $companyA->id,
        'email' => 'a@example.com',
    ]));

    $link = withTenant($companyA, fn () => app(IssuePortalMagicLink::class)->execute($customerA, sendEmail: false));

    withTenant($companyB, function () use ($link, $companyA): void {
        $hashed = hash('sha256', $link['token']);

        $token = PortalToken::query()
            ->withoutGlobalScopes()
            ->where('token', $hashed)
            ->first();

        expect($token)->not->toBeNull()
            ->and($token->company_id)->toBe($companyA->id);
    });

    $this->postJson('/api/v1/portal/auth/exchange', ['token' => $link['token']])
        ->assertOk();

    expect(PortalAccount::query()->withoutGlobalScopes()->count())->toBe(1);
});

test('customer portal invite endpoint sends invite link', function () {
    Mail::fake();

    $company = Company::factory()->create();
    $user = withTenant($company, fn () => createBillingActor($company));
    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'invite@example.com',
    ]));

    $this->actingAs($user)
        ->postJson('/api/v1/customers/'.$customer->id.'/portal-invite')
        ->assertOk()
        ->assertJsonStructure(['data' => ['token', 'url', 'expires_at']]);

    Mail::assertSent(PortalMagicLinkMail::class);

    expect($customer->fresh()->portal_invited_at)->not->toBeNull();
});
