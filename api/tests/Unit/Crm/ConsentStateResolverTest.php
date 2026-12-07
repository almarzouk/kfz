<?php

use App\Domain\Crm\Support\ConsentStateResolver;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;

test('latest consent wins per channel', function () {
    $company = Company::factory()->create();
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    withTenant($company, function () use ($company, $customer): void {
        CustomerConsent::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'sms',
            'granted' => true,
            'source' => 'verbal_confirmed',
            'created_at' => now()->subDay(),
        ]);
        CustomerConsent::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'sms',
            'granted' => false,
            'source' => 'manual',
            'created_at' => now(),
        ]);
        CustomerConsent::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'email_marketing',
            'granted' => true,
            'source' => 'portal',
            'created_at' => now(),
        ]);
    });

    $resolver = app(ConsentStateResolver::class);
    $latest = $resolver->latestByChannel($customer);

    expect($latest['sms']['granted'])->toBeFalse()
        ->and($latest['sms']['source'])->toBe('manual')
        ->and($latest['email_marketing']['granted'])->toBeTrue()
        ->and($latest['whatsapp']['granted'])->toBeFalse();
});

test('isGranted reflects latest row only', function () {
    $company = Company::factory()->create();
    $customer = Customer::factory()->create(['company_id' => $company->id]);

    withTenant($company, function () use ($company, $customer): void {
        CustomerConsent::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'phone',
            'granted' => true,
            'created_at' => now()->subHour(),
        ]);
        CustomerConsent::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'channel' => 'phone',
            'granted' => false,
            'created_at' => now(),
        ]);
    });

    expect(app(ConsentStateResolver::class)->isGranted($customer, 'phone'))->toBeFalse();
});
