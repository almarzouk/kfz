<?php

namespace App\Console\Commands;

use App\Domain\Subscriptions\Actions\RollSubscriptionPeriods;
use App\Models\Company;
use Illuminate\Console\Command;

final class RollSubscriptionPeriodsCommand extends Command
{
    protected $signature = 'subscriptions:roll-periods {--company=}';

    protected $description = 'Roll subscription billing periods and generate period invoices';

    public function handle(RollSubscriptionPeriods $rollSubscriptionPeriods): int
    {
        $company = $this->option('company')
            ? Company::query()->find($this->option('company'))
            : null;

        $count = $rollSubscriptionPeriods->execute($company);

        $this->info("Rolled {$count} subscription period(s).");

        return self::SUCCESS;
    }
}
