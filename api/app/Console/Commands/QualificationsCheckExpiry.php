<?php

namespace App\Console\Commands;

use App\Domain\People\Jobs\ScanExpiringQualifications;
use Illuminate\Console\Command;

final class QualificationsCheckExpiry extends Command
{
    protected $signature = 'qualifications:check-expiry';

    protected $description = 'Notify managers about employee qualifications expiring in 60 or 14 days';

    public function handle(ScanExpiringQualifications $scanner): int
    {
        $count = $scanner->run();

        $this->info("Sent {$count} qualification expiry notifications.");

        return self::SUCCESS;
    }
}
