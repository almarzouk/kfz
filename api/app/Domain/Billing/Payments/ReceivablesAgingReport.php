<?php

namespace App\Domain\Billing\Payments;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\Company;
use Illuminate\Support\Carbon;

final class ReceivablesAgingReport
{
    public function __construct(private readonly PaymentStatusCalculator $paymentStatusCalculator) {}

    /**
     * @return array{
     *     buckets: array{
     *         current: array{label: string, count: int, open_cents: int},
     *         days_1_30: array{label: string, count: int, open_cents: int},
     *         days_31_60: array{label: string, count: int, open_cents: int},
     *         days_61_90: array{label: string, count: int, open_cents: int},
     *         days_90_plus: array{label: string, count: int, open_cents: int}
     *     },
     *     total_open_cents: int,
     *     documents: list<array<string, mixed>>
     * }
     */
    public function forCompany(Company $company, ?Carbon $asOf = null): array
    {
        $asOf ??= now()->startOfDay();

        $buckets = [
            'current' => ['label' => 'Nicht fällig', 'count' => 0, 'open_cents' => 0],
            'days_1_30' => ['label' => '1–30 Tage', 'count' => 0, 'open_cents' => 0],
            'days_31_60' => ['label' => '31–60 Tage', 'count' => 0, 'open_cents' => 0],
            'days_61_90' => ['label' => '61–90 Tage', 'count' => 0, 'open_cents' => 0],
            'days_90_plus' => ['label' => '> 90 Tage', 'count' => 0, 'open_cents' => 0],
        ];

        $documents = [];
        $totalOpen = 0;

        $invoices = BillingDocument::query()
            ->where('company_id', $company->id)
            ->whereIn('type', [BillingDocumentType::Invoice->value, BillingDocumentType::SubscriptionInvoice->value])
            ->whereNotIn('status', [
                BillingDocumentStatus::Draft->value,
                BillingDocumentStatus::Paid->value,
                BillingDocumentStatus::Cancelled->value,
            ])
            ->with(['customer', 'vehicle', 'payments'])
            ->orderBy('due_date')
            ->get();

        foreach ($invoices as $invoice) {
            $openCents = $this->paymentStatusCalculator->openCents($invoice);

            if ($openCents <= 0) {
                continue;
            }

            $bucketKey = $this->bucketKey($invoice, $asOf);
            $buckets[$bucketKey]['count']++;
            $buckets[$bucketKey]['open_cents'] += $openCents;
            $totalOpen += $openCents;

            $documents[] = [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'status' => $invoice->status instanceof BillingDocumentStatus
                    ? $invoice->status->value
                    : (string) $invoice->status,
                'customer_id' => $invoice->customer_id,
                'customer_name' => data_get($invoice->customer_snapshot, 'company_name')
                    ?: trim(implode(' ', array_filter([
                        data_get($invoice->customer_snapshot, 'first_name'),
                        data_get($invoice->customer_snapshot, 'last_name'),
                    ]))),
                'due_date' => $invoice->due_date?->toDateString(),
                'open_cents' => $openCents,
                'gross_cents' => $this->paymentStatusCalculator->grossCents($invoice),
                'paid_cents' => $this->paymentStatusCalculator->totalPaidCents($invoice),
                'dunning_level' => $invoice->dunning_level,
                'dunning_fee_cents' => $invoice->dunning_fee_cents,
                'aging_bucket' => $bucketKey,
                'days_overdue' => $this->daysOverdue($invoice, $asOf),
            ];
        }

        return [
            'buckets' => $buckets,
            'total_open_cents' => $totalOpen,
            'documents' => $documents,
        ];
    }

    private function bucketKey(BillingDocument $invoice, Carbon $asOf): string
    {
        if ($invoice->due_date === null || $invoice->due_date->greaterThanOrEqualTo($asOf)) {
            return 'current';
        }

        $days = (int) $invoice->due_date->diffInDays($asOf, false);

        return match (true) {
            $days <= 30 => 'days_1_30',
            $days <= 60 => 'days_31_60',
            $days <= 90 => 'days_61_90',
            default => 'days_90_plus',
        };
    }

    private function daysOverdue(BillingDocument $invoice, Carbon $asOf): int
    {
        if ($invoice->due_date === null || $invoice->due_date->greaterThanOrEqualTo($asOf)) {
            return 0;
        }

        return (int) $invoice->due_date->diffInDays($asOf, false);
    }
}
