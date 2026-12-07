<?php

namespace App\Console\Commands;

use App\Domain\Platform\Demo\DemoWorkshop;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

class DemoResetCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'demo:reset {--force : Run without confirmation in production}';

    protected $description = 'Rebuild the demo workshop data (only the demo tenant is touched)';

    public function handle(DemoWorkshop $demoWorkshop): int
    {
        if (! DemoWorkshop::enabled()) {
            $this->warn('Demo-Reset übersprungen: KFZ_DEMO_SEED_ENABLED ist nicht gesetzt.');

            return self::SUCCESS;
        }

        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $demoWorkshop
            ->reportUsing(function (string $line): void {
                $this->line($line);
            })
            ->reset();

        return self::SUCCESS;
    }
}
