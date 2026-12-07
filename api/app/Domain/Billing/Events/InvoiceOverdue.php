<?php

namespace App\Domain\Billing\Events;

use App\Models\BillingDocument;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class InvoiceOverdue
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly BillingDocument $document) {}
}
