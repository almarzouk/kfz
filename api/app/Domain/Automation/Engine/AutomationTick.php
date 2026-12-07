<?php

namespace App\Domain\Automation\Engine;

use App\Models\Company;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Support\Carbon;

final class AutomationTick
{
    public function __construct(
        private readonly ScheduleHorizonMaterializer $scheduleHorizonMaterializer,
        private readonly ExecutionDispatcher $executionDispatcher,
    ) {}

    public function execute(?Company $company = null, ?Carbon $asOf = null): array
    {
        $asOf ??= now();

        if ($company === null && CurrentTenant::checkSet()) {
            $company = CurrentTenant::company();
        }

        $materialized = $this->runForTenant($company, function () use ($company, $asOf): int {
            return $this->scheduleHorizonMaterializer->execute($company, $asOf);
        });

        $dispatched = $this->runForTenant($company, function () use ($company, $asOf): int {
            return $this->executionDispatcher->dispatchDue($company, $asOf);
        });

        return [
            'materialized' => $materialized,
            'dispatched' => $dispatched,
        ];
    }

    private function runForTenant(?Company $company, callable $callback): int
    {
        if ($company !== null && ! CurrentTenant::checkSet()) {
            CurrentTenant::set($company->id, $company);
            CurrentTenant::applyDatabaseContext();

            try {
                return (int) $callback();
            } finally {
                CurrentTenant::clearDatabaseContext();
                CurrentTenant::forget();
            }
        }

        return (int) $callback();
    }
}
