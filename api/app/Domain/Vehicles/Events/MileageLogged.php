<?php

namespace App\Domain\Vehicles\Events;

use App\Models\MileageLog;
use App\Models\Vehicle;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class MileageLogged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public MileageLog $log,
        public Vehicle $vehicle,
    ) {}
}
