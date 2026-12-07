<?php

namespace App\Console\Commands;

use App\Domain\Platform\Billing\BillingLifecycleManager;
use App\Domain\Platform\Billing\BillingStatus;
use App\Models\Company;
use Illuminate\Console\Command;

class ExpireTrials extends Command
{
    protected $signature = 'billing:expire-trials';

    protected $description = 'Suspend tenants whose trial ended without an active subscription';

    public function handle(BillingLifecycleManager $lifecycle): int
    {
        $count = 0;

        Company::query()
            ->where('billing_status', BillingStatus::TRIALING)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->each(function (Company $company) use ($lifecycle, &$count): void {
                $lifecycle->expireTrial($company);
                $count++;
            });

        $this->info("Processed {$count} expired trials.");

        return self::SUCCESS;
    }
}
