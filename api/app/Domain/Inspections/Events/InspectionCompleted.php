<?php

namespace App\Domain\Inspections\Events;

use App\Models\InspectionReport;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class InspectionCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(public InspectionReport $report) {}
}
