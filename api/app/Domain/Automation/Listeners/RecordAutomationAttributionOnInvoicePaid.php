<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Attribution\RecordAutomationAttribution;
use App\Domain\Billing\Events\InvoicePaid;

final class RecordAutomationAttributionOnInvoicePaid
{
    public function __construct(private readonly RecordAutomationAttribution $recordAutomationAttribution) {}

    public function handle(InvoicePaid $event): void
    {
        $this->recordAutomationAttribution->forPaidInvoice($event->document->fresh(['payments']));
    }
}
