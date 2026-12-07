<?php

namespace App\Console\Commands;

use App\Domain\Inventory\Actions\VerifyStockLedger;
use Illuminate\Console\Command;

final class VerifyStockLedgerCommand extends Command
{
    protected $signature = 'stock:verify-ledger {--company=}';

    protected $description = 'Verify cached stock levels match movement ledger sums';

    public function handle(VerifyStockLedger $verifyStockLedger): int
    {
        $drifts = $verifyStockLedger->drift();

        if ($drifts === []) {
            $this->info('Stock ledger is healthy.');

            return self::SUCCESS;
        }

        foreach ($drifts as $drift) {
            $this->error(sprintf(
                'Drift part=%s location=%s cached=%s ledger=%s',
                $drift['part_id'],
                $drift['location_id'],
                $drift['cached'],
                $drift['ledger'],
            ));
        }

        return self::FAILURE;
    }
}
