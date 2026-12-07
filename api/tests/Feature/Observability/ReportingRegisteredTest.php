<?php

use App\Models\Company;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Contracts\Console\Kernel;
use Tests\Support\Observability\FailingObservabilityCommand;
use Tests\Support\Observability\FailingTenantJob;
use Tests\Support\Observability\SentryTestClient;

test('unhandled api, queue and console exceptions each produce one captured event', function () {
    $transport = SentryTestClient::install();
    $this->app->make(Kernel::class)
        ->registerCommand(new FailingObservabilityCommand);
    $company = Company::factory()->create();

    $this->getJson('/api/v1/_diagnostics/boom')->assertStatus(500);

    try {
        FailingTenantJob::dispatchSync($company->id);
    } catch (RuntimeException) {
    }

    try {
        $this->withoutMockingConsoleOutput();
        $this->artisan('observability:boom');
    } catch (RuntimeException $e) {
        report($e);
    }

    $events = $transport->exceptionEvents();

    expect($events)->toHaveCount(3);

    foreach ($events as $event) {
        expect($event->getEnvironment())->not->toBeEmpty()
            ->and($event->getRelease())->toBe('test-release')
            ->and($event->getTags()['company_id'] ?? null)->not->toBeEmpty();
    }

    expect($events[0]->getTags()['route'] ?? null)->toBe('api/v1/_diagnostics/boom')
        ->and($events[1]->getTags()['job'] ?? null)->toBe(FailingTenantJob::class)
        ->and($events[2]->getTags()['command'] ?? null)->toBe('observability:boom');
});

afterEach(function () {
    CurrentTenant::forget();
});
