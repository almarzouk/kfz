<?php

namespace App\Domain\Billing\Payments;

use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\BillingTotalsCalculator;
use App\Domain\Billing\Exceptions\BillingDocumentException;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateDunningDocument
{
    public function __construct(
        private readonly PaymentStatusCalculator $paymentStatusCalculator,
        private readonly BillingTotalsCalculator $totalsCalculator,
        private readonly FinalizeBillingDocument $finalizeBillingDocument,
    ) {}

    public function execute(
        Company $company,
        BillingDocument $invoice,
        int $level,
        ?int $feeCents = null,
        ?User $actor = null,
    ): BillingDocument {
        $invoiceType = $invoice->type instanceof BillingDocumentType
            ? $invoice->type
            : BillingDocumentType::from((string) $invoice->type);

        if ($invoiceType !== BillingDocumentType::Invoice) {
            throw BillingDocumentException::invalidPaymentTarget();
        }

        if ($invoice->isDraft()) {
            throw BillingDocumentException::notDraft('dunning');
        }

        if ($this->paymentStatusCalculator->openCents($invoice) <= 0) {
            throw new BillingDocumentException('Invoice has no open balance.');
        }

        $type = $level <= 1 ? BillingDocumentType::PaymentReminder : BillingDocumentType::DunningNotice;
        $settings = is_array($company->settings) ? $company->settings : [];
        $defaultFee = (int) ($settings['default_dunning_fee_cents'] ?? 500);
        $feeCents = $type === BillingDocumentType::PaymentReminder ? 0 : ($feeCents ?? $defaultFee);

        return DB::transaction(function () use ($company, $invoice, $level, $feeCents, $type, $actor): BillingDocument {
            $openCents = $this->paymentStatusCalculator->openCents($invoice);

            $document = BillingDocument::query()->create([
                'type' => $type,
                'status' => BillingDocumentStatus::Draft,
                'customer_id' => $invoice->customer_id,
                'vehicle_id' => $invoice->vehicle_id,
                'work_order_id' => $invoice->work_order_id,
                'related_document_id' => $invoice->id,
                'customer_snapshot' => $invoice->customer_snapshot,
                'vehicle_snapshot' => $invoice->vehicle_snapshot,
                'issue_date' => now()->toDateString(),
                'service_date' => $invoice->service_date,
                'due_date' => now()->addDays(7)->toDateString(),
                'dunning_level' => $level,
                'dunning_fee_cents' => $feeCents,
                'footer_text' => $type === BillingDocumentType::PaymentReminder
                    ? 'Bitte begleichen Sie den offenen Betrag umgehend.'
                    : "Mahnstufe {$level}. Bei Nichtzahlung behalten wir uns weitere Schritte vor.",
            ]);

            BillingDocumentItem::query()->create([
                'document_id' => $document->id,
                'position' => 1,
                'type' => 'fee',
                'title' => $type === BillingDocumentType::PaymentReminder
                    ? 'Offener Rechnungsbetrag'
                    : "Offener Rechnungsbetrag ({$invoice->number})",
                'description' => $type === BillingDocumentType::PaymentReminder
                    ? 'Zahlungserinnerung ohne Mahngebühr'
                    : "Mahnung Stufe {$level}",
                'qty' => 1,
                'unit' => 'Stk',
                'unit_price_cents' => $openCents,
                'vat_rate' => 0,
            ]);

            if ($feeCents > 0) {
                BillingDocumentItem::query()->create([
                    'document_id' => $document->id,
                    'position' => 2,
                    'type' => 'fee',
                    'title' => 'Mahngebühr',
                    'qty' => 1,
                    'unit' => 'Stk',
                    'unit_price_cents' => $feeCents,
                    'vat_rate' => 0,
                ]);
            }

            $document->load('items');
            $document->update([
                'totals' => $this->totalsCalculator->calculate($document->items),
            ]);

            $invoice->update([
                'dunning_level' => max((int) $invoice->dunning_level, $level),
                'dunning_fee_cents' => (int) $invoice->dunning_fee_cents + $feeCents,
            ]);

            return $this->finalizeBillingDocument->execute(
                $company,
                $document->fresh(['items', 'customer', 'vehicle']),
                $actor,
            );
        });
    }
}
