<?php

use App\Support\Tenancy\CurrentTenant;
use Tests\Support\Observability\FailingTenantJob;
use Tests\Support\Observability\SentryTestClient;

test('queued job events do not leak company_id between tenants on one worker', function () {
    $transport = SentryTestClient::install();
    ['companyA' => $companyA, 'companyB' => $companyB] = createTenantPair();

    try {
        FailingTenantJob::dispatchSync($companyA->id);
    } catch (RuntimeException) {
    }

    try {
        FailingTenantJob::dispatchSync($companyB->id);
    } catch (RuntimeException) {
    }

    $events = $transport->exceptionEvents();

    expect($events)->toHaveCount(2)
        ->and($events[0]->getTags()['company_id'] ?? null)->toBe($companyA->id)
        ->and($events[1]->getTags()['company_id'] ?? null)->toBe($companyB->id)
        ->and($events[1]->getTags()['company_id'] ?? null)->not->toBe($companyA->id);
});

afterEach(function () {
    CurrentTenant::forget();
});
