<?php

namespace App\Domain\Crm\Events;

use App\Models\Communication;
use App\Models\Customer;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CommunicationLogged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Customer $customer,
        public Communication $communication,
    ) {}
}
