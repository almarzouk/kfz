<?php

namespace App\Console\Commands;

use App\Domain\Automation\Engine\AutomationTick;
use App\Models\Company;
use Illuminate\Console\Command;

class AutomationTickCommand extends Command
{
    protected $signature = 'automation:tick {--company= : Limit tick to one tenant company id}';

    protected $description = 'Materialize schedule occurrences and dispatch due automation executions';

    public function handle(AutomationTick $automationTick): int
    {
        $companyId = $this->option('company');
        $company = is_string($companyId) && $companyId !== ''
            ? Company::query()->find($companyId)
            : null;

        if ($company !== null) {
            $result = $automationTick->execute($company);

            $this->info("Materialized {$result['materialized']}, dispatched {$result['dispatched']} for company {$company->id}.");

            return self::SUCCESS;
        }

        $totalMaterialized = 0;
        $totalDispatched = 0;

        Company::query()->orderBy('id')->chunkById(50, function ($companies) use ($automationTick, &$totalMaterialized, &$totalDispatched): void {
            foreach ($companies as $tenant) {
                $result = $automationTick->execute($tenant);
                $totalMaterialized += $result['materialized'];
                $totalDispatched += $result['dispatched'];
            }
        });

        $this->info("Materialized {$totalMaterialized}, dispatched {$totalDispatched} across all tenants.");

        return self::SUCCESS;
    }
}
