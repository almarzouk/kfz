<?php

namespace App\Domain\People\Events;

use App\Models\TimeEntry;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class WorkTimerStarted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly TimeEntry $entry) {}
}
