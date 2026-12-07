<?php

namespace App\Domain\Billing\States;

enum BillingDocumentType: string
{
    case Quote = 'quote';
    case OrderConfirmation = 'order_confirmation';
    case Invoice = 'invoice';
    case CreditNote = 'credit_note';
    case SubscriptionInvoice = 'subscription_invoice';
    case PaymentReminder = 'payment_reminder';
    case DunningNotice = 'dunning_notice';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function counterType(): string
    {
        return match ($this) {
            self::Quote => 'quote',
            self::Invoice, self::SubscriptionInvoice => 'invoice',
            self::CreditNote => 'credit_note',
            self::OrderConfirmation => 'order_confirmation',
            self::PaymentReminder => 'payment_reminder',
            self::DunningNotice => 'dunning_notice',
        };
    }

    public function settingsPrefixKey(): string
    {
        return match ($this) {
            self::Quote => 'quote_prefix',
            self::Invoice, self::SubscriptionInvoice => 'invoice_prefix',
            self::CreditNote => 'credit_note_prefix',
            self::OrderConfirmation => 'order_confirmation_prefix',
            self::PaymentReminder => 'payment_reminder_prefix',
            self::DunningNotice => 'dunning_notice_prefix',
        };
    }

    public function defaultPrefix(): string
    {
        return match ($this) {
            self::Quote => 'AN',
            self::Invoice, self::SubscriptionInvoice => 'RE',
            self::CreditNote => 'GS',
            self::OrderConfirmation => 'AB',
            self::PaymentReminder => 'ZE',
            self::DunningNotice => 'MA',
        };
    }
}
