<?php

namespace App\Domain\Crm\Events;

use App\Models\Customer;
use App\Models\CustomerConsent;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ConsentChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Customer $customer,
        public CustomerConsent $consent,
        public bool $previousGranted,
    ) {}
}
