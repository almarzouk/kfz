<?php

namespace App\Domain\People\Events;

use App\Models\EmployeeQualification;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class QualificationExpiring
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly EmployeeQualification $qualification,
        public readonly int $daysUntilExpiry,
    ) {}
}
