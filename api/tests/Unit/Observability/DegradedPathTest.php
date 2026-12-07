<?php

use App\Support\Observability\DegradedPath;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

test('degraded path records carry the five contract fields and default company_id to none', function () {
    CurrentTenant::forget();
    Event::fake([MessageLogged::class]);

    DegradedPath::record([
        'event' => 'inventory.consumption_skipped',
        'entity_type' => 'WorkOrderItem',
        'entity_id' => 'item-1',
        'reason' => 'no_stock_location',
    ]);

    Event::assertDispatched(MessageLogged::class, function (MessageLogged $log): bool {
        return $log->level === 'warning'
            && $log->message === 'inventory.consumption_skipped'
            && $log->context['event'] === 'inventory.consumption_skipped'
            && $log->context['company_id'] === 'none'
            && $log->context['entity_type'] === 'WorkOrderItem'
            && $log->context['entity_id'] === 'item-1'
            && $log->context['reason'] === 'no_stock_location';
    });
});
