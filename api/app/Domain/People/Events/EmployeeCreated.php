<?php

namespace App\Domain\People\Events;

use App\Models\EmployeeProfile;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class EmployeeCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly EmployeeProfile $employee) {}
}
