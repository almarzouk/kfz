<?php

namespace App\Support\Observability;

use App\Support\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Log;

final class DegradedPath
{
    private static bool $emittedThisCycle = false;

    public static function resetCycle(): void
    {
        self::$emittedThisCycle = false;
    }

    public static function once(callable $callback): void
    {
        if (self::$emittedThisCycle) {
            return;
        }

        self::$emittedThisCycle = true;
        $callback();
    }

    /**
     * @param  array{event: string, entity_type: string, entity_id: string, reason: string, company_id?: string}  $record
     */
    public static function record(array $record): void
    {
        Log::warning($record['event'], [
            'event' => $record['event'],
            'company_id' => $record['company_id'] ?? (CurrentTenant::checkSet() ? CurrentTenant::id() : 'none'),
            'entity_type' => $record['entity_type'],
            'entity_id' => $record['entity_id'],
            'reason' => $record['reason'],
        ]);
    }
}
