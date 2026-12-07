<?php

namespace App\Domain\Automation\Events;

use App\Models\ServiceRecord;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ServiceRecorded
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly ServiceRecord $serviceRecord) {}
}
