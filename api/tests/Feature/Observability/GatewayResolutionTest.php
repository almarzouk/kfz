<?php

use App\Domain\Messaging\Sms\FakeSmsGateway;
use App\Domain\Messaging\Sms\SmsGateway;
use App\Domain\Platform\Billing\FakeStripeBillingGateway;
use App\Domain\Platform\Billing\StripeBillingGateway;
use App\Support\Observability\ProductionChannelMisconfigured;

test('production refuses to resolve fake sms and payment gateways', function () {
    $this->app['env'] = 'production';
    config([
        'sms.driver' => 'fake',
        'billing.stripe.fake' => true,
    ]);
    $this->app->forgetInstance(SmsGateway::class);
    $this->app->forgetInstance(StripeBillingGateway::class);

    expect(fn () => app(SmsGateway::class))
        ->toThrow(ProductionChannelMisconfigured::class)
        ->and(fn () => app(StripeBillingGateway::class))
        ->toThrow(ProductionChannelMisconfigured::class);
});

test('testing still resolves the fake sms and payment gateways', function () {
    expect(app()->environment())->toBe('testing')
        ->and(app(SmsGateway::class))->toBeInstanceOf(FakeSmsGateway::class)
        ->and(app(StripeBillingGateway::class))->toBeInstanceOf(FakeStripeBillingGateway::class);
});
