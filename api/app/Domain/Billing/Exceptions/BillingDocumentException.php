<?php

namespace App\Domain\Billing\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class BillingDocumentException extends ConflictHttpException
{
    public static function notDraft(string $action): self
    {
        return new self("Document is not editable for {$action}.");
    }

    public static function alreadyFinalized(): self
    {
        return new self('Document is already finalized.');
    }

    public static function emptyItems(): self
    {
        return new self('Document must contain at least one billable item.');
    }

    public static function invalidCreditNoteSource(): self
    {
        return new self('Credit notes can only be created from finalized invoices.');
    }

    public static function invalidPaymentTarget(): self
    {
        return new self('Payments can only be recorded against finalized invoices.');
    }

    public static function integrityChainBroken(string $documentNumber): self
    {
        return new self("Integrity hash chain broken at document {$documentNumber}.");
    }
}
