<?php

namespace App\Domain\Automation\Support;

use App\Models\Customer;
use App\Models\ServiceRecord;
use App\Models\Vehicle;

final class AutomationSubjectContext
{
    public function __construct(
        public readonly string $subjectType,
        public readonly string $subjectId,
        public readonly ?Customer $customer = null,
        public readonly ?Vehicle $vehicle = null,
        public readonly ?ServiceRecord $serviceRecord = null,
    ) {}
}
