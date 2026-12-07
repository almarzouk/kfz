<?php

use Tests\Support\Observability\SentryTestClient;

test('a throwing transport does not change the http response or raise a secondary exception', function () {
    $baseline = $this->getJson('/api/v1/_diagnostics/boom');

    $transport = SentryTestClient::install();
    $transport->throwOnSend = true;

    $response = $this->getJson('/api/v1/_diagnostics/boom');

    expect($response->status())->toBe($baseline->status())
        ->and($response->json('title'))->toBe($baseline->json('title'))
        ->and($response->json('status'))->toBe($baseline->json('status'));
});

test('an empty dsn leaves the application behaving normally', function () {
    expect(config('sentry.dsn'))->toBe('')
        ->and(config('sentry.send_default_pii'))->toBeFalse()
        ->and(config('sentry.sample_rate'))->toBe(1.0);

    $this->getJson('/api/v1/health')->assertOk();
    $this->getJson('/api/v1/_diagnostics/boom')->assertStatus(500);
});
