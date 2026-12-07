<?php

use App\Domain\Messaging\Sms\FakeSmsGateway;
use App\Domain\Messaging\Sms\SmsGateway;
use App\Domain\Platform\Billing\FakeStripeBillingGateway;
use App\Domain\Platform\Billing\StripeBillingGateway;
use App\Providers\AppServiceProvider;
use App\Support\Observability\ProductionChannelMisconfigured;
use App\Support\Observability\ValidateProductionConfiguration;

function validProductionChannels(): array
{
    return [
        'sms.driver' => 'seven_io',
        'sms.seven_io.api_key' => 'sms-key',
        'billing.stripe.fake' => false,
        'billing.stripe.secret' => 'sk_test',
        'mail.default' => 'smtp',
        'services.gotenberg.url' => 'http://gotenberg:3000',
        'filesystems.default' => 's3',
        'filesystems.disks.s3.key' => 'key',
        'filesystems.disks.s3.secret' => 'secret',
        'filesystems.disks.s3.bucket' => 'werkstattos',
    ];
}

dataset('invalid production channels', [
    'sms' => ['sms.driver', 'fake', 'SMS', 'sms.driver'],
    'payment' => ['billing.stripe.fake', true, 'Payment', 'billing.stripe.fake'],
    'mail' => ['mail.default', 'log', 'Mail', 'mail.default'],
    'pdf' => ['services.gotenberg.url', '', 'PDF rendering', 'services.gotenberg.url'],
    'storage' => ['filesystems.default', 'local', 'Object storage', 'filesystems.default'],
]);

test('production boot fails and names the channel when a critical channel is invalid', function (string $key, mixed $value, string $label, string $configKey) {
    $this->app['env'] = 'production';
    config(validProductionChannels());
    config([$key => $value]);

    expect(fn () => (new AppServiceProvider($this->app))->boot())
        ->toThrow(function (ProductionChannelMisconfigured $e) use ($label, $configKey) {
            expect($e->label)->toBe($label)
                ->and($e->configKey)->toBe($configKey)
                ->and($e->getMessage())->toContain($label)
                ->and($e->getMessage())->toContain($configKey);
        });
})->with('invalid production channels');

test('production boot succeeds when every critical channel is valid', function () {
    $this->app['env'] = 'production';
    config(validProductionChannels());

    expect(fn () => app(ValidateProductionConfiguration::class)())->not->toThrow(ProductionChannelMisconfigured::class);
});

test('non-production boot succeeds and keeps fake implementations available', function () {
    $this->app['env'] = 'testing';
    config([
        'sms.driver' => 'fake',
        'billing.stripe.fake' => true,
        'mail.default' => 'array',
    ]);

    expect(fn () => (new AppServiceProvider($this->app))->boot())
        ->not->toThrow(ProductionChannelMisconfigured::class)
        ->and(app(SmsGateway::class))
        ->toBeInstanceOf(FakeSmsGateway::class)
        ->and(app(StripeBillingGateway::class))
        ->toBeInstanceOf(FakeStripeBillingGateway::class);
});
