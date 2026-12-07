<?php

namespace App\Domain\People\Events;

use App\Models\Availability;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AbsenceApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Availability $availability) {}
}
