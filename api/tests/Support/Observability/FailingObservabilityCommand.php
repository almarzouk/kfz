<?php

namespace Tests\Support\Observability;

use App\Support\Observability\SentryContext;
use Illuminate\Console\Command;

final class FailingObservabilityCommand extends Command
{
    protected $signature = 'observability:boom';

    protected $description = 'Intentional failure for observability tests';

    public function handle(): never
    {
        SentryContext::applyForCommand((string) $this->getName());

        throw new \RuntimeException('command boom');
    }
}
