<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Engine\RuleEngine;
use App\Domain\Automation\Events\ServiceRecorded;

final class RunRuleEngineOnServiceRecorded
{
    public function __construct(private readonly RuleEngine $ruleEngine) {}

    public function handle(ServiceRecorded $event): void
    {
        $this->ruleEngine->handleServiceRecorded($event->serviceRecord);
    }
}
