<?php

namespace App\Domain\Scheduling\Events;

use App\Models\Appointment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AppointmentBooked
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Appointment $appointment) {}
}
