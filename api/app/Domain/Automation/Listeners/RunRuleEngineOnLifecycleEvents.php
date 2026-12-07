<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Engine\RuleEngine;
use App\Domain\Billing\Events\InvoicePaid;
use App\Domain\Scheduling\Events\AppointmentMissed;

final class RunRuleEngineOnLifecycleEvents
{
    public function __construct(private readonly RuleEngine $ruleEngine) {}

    public function handleInvoicePaid(InvoicePaid $event): void
    {
        $this->ruleEngine->handleInvoicePaid($event->document);
    }

    public function handleAppointmentMissed(AppointmentMissed $event): void
    {
        $this->ruleEngine->handleAppointmentMissed($event->appointment);
    }
}
