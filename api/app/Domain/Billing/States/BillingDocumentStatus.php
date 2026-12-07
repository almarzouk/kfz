<?php

namespace App\Domain\Billing\States;

enum BillingDocumentStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
    case Sent = 'sent';
    case Approved = 'approved';
    case Declined = 'declined';
    case Expired = 'expired';
    case Paid = 'paid';
    case PartiallyPaid = 'partially_paid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function isLocked(): bool
    {
        return $this !== self::Draft;
    }
}
