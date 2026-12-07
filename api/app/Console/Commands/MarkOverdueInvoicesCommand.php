<?php

namespace App\Console\Commands;

use App\Domain\Billing\Payments\MarkOverdueInvoices;
use Illuminate\Console\Command;

final class MarkOverdueInvoicesCommand extends Command
{
    protected $signature = 'invoices:mark-overdue';

    protected $description = 'Mark open invoices past due date as overdue and emit InvoiceOverdue events';

    public function handle(MarkOverdueInvoices $markOverdueInvoices): int
    {
        $count = $markOverdueInvoices->execute();

        $this->info("Marked {$count} invoice(s) as overdue.");

        return self::SUCCESS;
    }
}
