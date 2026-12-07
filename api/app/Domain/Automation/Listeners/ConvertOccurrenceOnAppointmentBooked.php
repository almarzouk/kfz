<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Engine\RuleEngine;
use App\Domain\Scheduling\Events\AppointmentBooked;

final class ConvertOccurrenceOnAppointmentBooked
{
    public function __construct(private readonly RuleEngine $ruleEngine) {}

    public function handle(AppointmentBooked $event): void
    {
        $this->ruleEngine->handleAppointmentBooked($event->appointment);
    }
}
