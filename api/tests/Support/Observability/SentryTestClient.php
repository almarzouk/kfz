<?php

namespace Tests\Support\Observability;

use App\Support\Observability\ScrubSentryEvent;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Support\Facades\Event;
use Sentry\ClientBuilder;
use Sentry\Laravel\Integration;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\Scope;

final class SentryTestClient
{
    public static function install(?CapturingSentryTransport $transport = null): CapturingSentryTransport
    {
        $transport ??= new CapturingSentryTransport;

        $client = ClientBuilder::create([
            'dsn' => 'http://public@localhost/1',
            'environment' => (string) app()->environment(),
            'release' => 'test-release',
            'send_default_pii' => false,
            'sample_rate' => 1.0,
            'traces_sample_rate' => 0,
            'ignore_exceptions' => config('sentry.ignore_exceptions'),
            'before_send' => [ScrubSentryEvent::class, 'handle'],
        ])->setTransport($transport)->getClient();

        SentrySdk::setCurrentHub(new Hub($client, new Scope));

        Event::listen(JobExceptionOccurred::class, function (JobExceptionOccurred $event): void {
            Integration::captureUnhandledException($event->exception);
        });

        return $transport;
    }
}
