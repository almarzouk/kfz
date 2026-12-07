<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Events\ServiceRecorded;
use App\Domain\Automation\Schedules\RecomputeServiceSchedule;

final class RecomputeScheduleOnServiceRecorded
{
    public function __construct(private readonly RecomputeServiceSchedule $recomputeServiceSchedule) {}

    public function handle(ServiceRecorded $event): void
    {
        $this->recomputeServiceSchedule->forRecord($event->serviceRecord);
    }
}
