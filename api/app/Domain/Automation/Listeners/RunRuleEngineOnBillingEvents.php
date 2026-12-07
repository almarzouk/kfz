<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Engine\RuleEngine;
use App\Domain\Billing\Events\InvoiceFinalized;
use App\Domain\Billing\Events\InvoiceOverdue;

final class RunRuleEngineOnBillingEvents
{
    public function __construct(private readonly RuleEngine $ruleEngine) {}

    public function handleInvoiceOverdue(InvoiceOverdue $event): void
    {
        $this->ruleEngine->handleInvoiceOverdue($event->document);
    }

    public function handleInvoiceFinalized(InvoiceFinalized $event): void
    {
        $this->ruleEngine->handleInvoiceFinalized($event->document);
    }
}
