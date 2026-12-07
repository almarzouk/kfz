<?php

namespace App\Domain\Billing\Payments;

use App\Domain\Billing\Events\InvoicePaid;
use App\Domain\Billing\Exceptions\BillingDocumentException;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RecordPayment
{
    public function __construct(private readonly PaymentStatusCalculator $paymentStatusCalculator) {}

    /**
     * @param array{
     *     method: string,
     *     amount_cents: int,
     *     paid_at: string,
     *     reference?: string|null
     * } $payload
     */
    public function execute(BillingDocument $document, array $payload, ?User $recorder = null): Payment
    {
        $type = $document->type instanceof BillingDocumentType
            ? $document->type
            : BillingDocumentType::from((string) $document->type);

        if (! in_array($type, [BillingDocumentType::Invoice, BillingDocumentType::SubscriptionInvoice], true)) {
            throw BillingDocumentException::invalidPaymentTarget();
        }

        $status = $document->status instanceof BillingDocumentStatus
            ? $document->status
            : BillingDocumentStatus::from((string) $document->status);

        if ($status === BillingDocumentStatus::Draft) {
            throw BillingDocumentException::notDraft('payment');
        }

        return DB::transaction(function () use ($document, $payload, $recorder): Payment {
            $payment = Payment::query()->create([
                'document_id' => $document->id,
                'method' => $payload['method'],
                'amount_cents' => $payload['amount_cents'],
                'paid_at' => $payload['paid_at'],
                'reference' => $payload['reference'] ?? null,
                'recorded_by' => $recorder?->id,
            ]);

            $document->load('payments');
            $previousStatus = $document->status;
            $document = $this->paymentStatusCalculator->refreshStatus($document);

            if ($document->status === BillingDocumentStatus::Paid && $previousStatus !== BillingDocumentStatus::Paid) {
                InvoicePaid::dispatch($document);
            }

            return $payment->fresh(['document', 'recorder']);
        });
    }
}
