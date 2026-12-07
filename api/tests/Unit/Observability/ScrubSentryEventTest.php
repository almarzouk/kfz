<?php

use App\Support\Observability\ScrubSentryEvent;
use Sentry\Event;
use Sentry\UserDataBag;

test('scrubber removes secrets and request payload while preserving required context', function () {
    $event = Event::createEvent();
    $event->setRelease('rel-1');
    $event->setEnvironment('testing');
    $event->setTag('company_id', 'tenant-1');
    $event->setTag('route', 'api/v1/customers/{customer}');
    $event->setUser(UserDataBag::createFromUserIdentifier('user-1'));
    $event->setRequest([
        'url' => 'https://api.example.test/api/v1/customers/abc',
        'data' => ['password' => 'hunter2', 'name' => 'Ada'],
        'headers' => [
            'Authorization' => ['Bearer secret-token'],
            'Cookie' => ['session=abc'],
            'Set-Cookie' => ['session=abc'],
            'X-XSRF-TOKEN' => ['csrf'],
            'Accept' => ['application/json'],
        ],
    ]);
    $event->setExtra([
        'password' => 'hunter2',
        'token' => 'abc',
        'secret' => 'shh',
        'api_key' => 'key',
        'dsn' => 'https://public@ingest.de.sentry.io/1',
        'iban' => 'DE00',
        'bic' => 'XXXX',
        'vin' => 'WVWZZZ',
        'email' => 'ada@example.test',
        'phone' => '0123',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'street' => 'Main',
        'address' => '1 Main St',
        'safe_context' => 'keep',
    ]);

    $scrubbed = (new ScrubSentryEvent)($event);

    expect($scrubbed)->not->toBeNull()
        ->and($scrubbed->getRelease())->toBe('rel-1')
        ->and($scrubbed->getTags()['company_id'])->toBe('tenant-1')
        ->and($scrubbed->getTags()['route'])->toBe('api/v1/customers/{customer}')
        ->and($scrubbed->getUser()?->getId())->toBe('user-1')
        ->and($scrubbed->getRequest())->not->toHaveKey('data')
        ->and($scrubbed->getRequest()['headers'] ?? [])->not->toHaveKeys([
            'Authorization',
            'Cookie',
            'Set-Cookie',
            'X-XSRF-TOKEN',
        ])
        ->and($scrubbed->getRequest()['headers']['Accept'] ?? null)->toBe(['application/json'])
        ->and($scrubbed->getExtra())->toBe(['safe_context' => 'keep']);
});
