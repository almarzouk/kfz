<?php

use App\Domain\Crm\Events\ConsentChanged;
use App\Domain\Messaging\CommunicationLogger;
use App\Mail\CustomerServiceMail;
use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

function createConsentActor(Company $company, string $role = 'office'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

test('recording consent appends history and returns latest state', function () {
    $company = Company::factory()->create();
    $user = createConsentActor($company, 'manager');

    $customer = withTenant($company, function () use ($company) {
        return Customer::factory()->create(['company_id' => $company->id]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/customers/{$customer->id}/consents", [
            'channel' => 'email_marketing',
            'granted' => true,
            'source' => 'verbal_confirmed',
            'proof' => 'Kunde bestätigte am Telefon.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.channel', 'email_marketing')
        ->assertJsonPath('data.granted', true);

    $this->actingAs($user)
        ->getJson("/api/v1/customers/{$customer->id}/consents")
        ->assertOk()
        ->assertJsonPath('data.latest.email_marketing.granted', true)
        ->assertJsonPath('data.latest.email_marketing.proof', 'Kunde bestätigte am Telefon.')
        ->assertJsonCount(1, 'data.history');
});

test('consent change writes audit row and dispatches ConsentChanged event', function () {
    Event::fake([ConsentChanged::class]);

    $company = Company::factory()->create();
    $user = createConsentActor($company, 'manager');

    $customer = withTenant($company, function () use ($company) {
        return Customer::factory()->create(['company_id' => $company->id]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/customers/{$customer->id}/consents", [
            'channel' => 'sms',
            'granted' => true,
            'source' => 'manual',
            'proof' => 'Schriftliche Bestätigung vor Ort.',
        ])
        ->assertCreated();

    $audit = AuditLog::query()
        ->where('subject_id', $customer->id)
        ->where('action', 'consent_changed')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->changes['after']['channel'])->toBe('sms')
        ->and($audit->changes['after']['granted'])->toBeTrue();

    Event::assertDispatched(ConsentChanged::class, function (ConsentChanged $event) use ($customer): bool {
        return $event->customer->id === $customer->id
            && $event->consent->channel === 'sms'
            && $event->previousGranted === false;
    });
});

test('mailable sent through communication logger appears once in timeline with status', function () {
    Mail::fake();

    $company = Company::factory()->create();
    $user = createConsentActor($company, 'office');

    $customer = withTenant($company, function () use ($company) {
        return Customer::factory()->create([
            'company_id' => $company->id,
            'email' => 'kunde@example.com',
        ]);
    });

    $this->actingAs($user);

    $communication = withTenant($company, function () use ($customer, $user) {
        return app(CommunicationLogger::class)->sendMailable(
            $customer,
            new CustomerServiceMail('Terminbestätigung', 'Ihr Termin ist bestätigt.'),
            $user,
            'Terminbestätigung',
            'Ihr Termin ist bestätigt.',
        );
    });

    expect($communication->status)->toBe('sent');

    Mail::assertSent(CustomerServiceMail::class);

    expect(Communication::query()->where('customer_id', $customer->id)->count())->toBe(1);

    $response = $this->getJson("/api/v1/customers/{$customer->id}/timeline")->assertOk();

    $communications = collect($response->json('data'))->where('type', 'communication')->values();

    expect($communications)->toHaveCount(1)
        ->and($communications[0]['meta']['status'])->toBe('sent')
        ->and($communications[0]['meta']['channel'])->toBe('email');
});

test('customer timeline merges communications notes and audit entries', function () {
    $company = Company::factory()->create();
    $user = createConsentActor($company, 'manager');

    $customer = withTenant($company, function () use ($company) {
        return Customer::factory()->create([
            'company_id' => $company->id,
            'notes' => 'Bevorzugt Nachmittags anrufen.',
        ]);
    });

    $this->actingAs($user);

    withTenant($company, function () use ($customer, $user): void {
        app(CommunicationLogger::class)->queueOutbound(
            customer: $customer,
            channel: 'email',
            direction: 'outbound',
            subject: 'Angebot',
            bodyPreview: 'Ihr Angebot liegt vor.',
            sentByType: 'user',
            sentById: $user->id,
        );
    });

    $this->postJson("/api/v1/customers/{$customer->id}/consents", [
        'channel' => 'whatsapp',
        'granted' => false,
        'source' => 'manual',
    ])->assertCreated();

    $response = $this->getJson("/api/v1/customers/{$customer->id}/timeline")->assertOk();

    $types = collect($response->json('data'))->pluck('type')->all();

    expect($types)->toContain('communication', 'audit', 'note');
});
