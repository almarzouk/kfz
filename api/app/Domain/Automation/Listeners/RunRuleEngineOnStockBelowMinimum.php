<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Engine\RuleEngine;
use App\Domain\Inventory\Events\StockBelowMinimum;

final class RunRuleEngineOnStockBelowMinimum
{
    public function __construct(private readonly RuleEngine $ruleEngine) {}

    public function handle(StockBelowMinimum $event): void
    {
        $this->ruleEngine->handleStockBelowMinimum($event->part);
    }
}
