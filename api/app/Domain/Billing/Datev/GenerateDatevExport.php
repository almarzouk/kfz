<?php

namespace App\Domain\Billing\Datev;

use App\Domain\Billing\Media\ArchiveBillingDocumentPdf;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

final class GenerateDatevExport
{
    public function __construct(private readonly ArchiveBillingDocumentPdf $archiveBillingDocumentPdf) {}

    /**
     * @return array{filename: string, zip_path: string, checksum: string}
     */
    public function execute(Company $company, int $year, int $month): array
    {
        $from = Carbon::create($year, $month, 1)->startOfDay();
        $to = $from->copy()->endOfMonth();

        $documents = BillingDocument::query()
            ->where('company_id', $company->id)
            ->whereIn('type', [
                BillingDocumentType::Invoice->value,
                BillingDocumentType::CreditNote->value,
                BillingDocumentType::SubscriptionInvoice->value,
            ])
            ->where('status', BillingDocumentStatus::Finalized->value)
            ->whereBetween('issue_date', [$from->toDateString(), $to->toDateString()])
            ->with(['customer', 'items'])
            ->orderBy('issue_date')
            ->orderBy('number')
            ->get();

        $payments = Payment::query()
            ->where('company_id', $company->id)
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
            ->with('document.customer')
            ->orderBy('paid_at')
            ->get();

        $csv = $this->buildCsv($company, $documents, $payments, $from);
        $periodKey = sprintf('%04d-%02d', $year, $month);
        $checksum = hash('sha256', $csv);

        $directory = storage_path('app/exports/datev');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $zipPath = $directory.'/datev-'.$company->id.'-'.$periodKey.'.zip';
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('DATEV-Export konnte nicht erstellt werden.');
        }

        $zip->addFromString("EXTF_Buchungsstapel_{$periodKey}.csv", $csv);

        foreach ($documents as $document) {
            if ($document->pdf_media_id === null) {
                continue;
            }

            try {
                $pdf = $this->archiveBillingDocumentPdf->read($document);
                $zip->addFromString('pdf/'.($document->number ?? $document->id).'.pdf', $pdf);
            } catch (RuntimeException) {
                continue;
            }
        }

        $zip->close();

        $this->lockPeriod($company, $periodKey, $checksum);

        return [
            'filename' => "datev-export-{$periodKey}.zip",
            'zip_path' => $zipPath,
            'checksum' => $checksum,
        ];
    }

    /** @param Collection<int, BillingDocument> $documents */
    /** @param Collection<int, Payment> $payments */
    private function buildCsv(Company $company, $documents, $payments, Carbon $from): string
    {
        $settings = $company->settings['datev'] ?? [];
        $accounts = is_array($settings['accounts'] ?? null) ? $settings['accounts'] : [];
        $revenue19 = (string) ($accounts['revenue_19'] ?? '8400');
        $revenue7 = (string) ($accounts['revenue_7'] ?? '8300');
        $revenue0 = (string) ($accounts['revenue_0'] ?? '8100');
        $debitorDefault = (string) ($accounts['debitor_default'] ?? '10000');
        $bankAccount = (string) ($accounts['bank'] ?? '1200');

        $created = now()->format('YmdHis');
        $periodStart = $from->format('Ymd');
        $periodEnd = $from->copy()->endOfMonth()->format('Ymd');

        $lines = [
            '"EXTF";700;21;"Buchungsstapel";13;'.$created.';'.($settings['berater_nr'] ?? '').';'.($settings['mandant_nr'] ?? '').';'.$periodStart.';'.$periodEnd.';"EUR";""',
            '"Umsatz (ohne Soll/Haben-Kz)";"Soll/Haben-Kennzeichen";"WKZ Umsatz";"Kurs";"Basis-Umsatz";"WKZ Basis-Umsatz";"Konto";"Gegenkonto (ohne BU-Schlüssel)";"BU-Schlüssel";"Belegdatum";"Belegfeld 1";"Buchungstext";"Kostenstelle"',
        ];

        foreach ($documents as $document) {
            $gross = number_format(((int) ($document->totals['gross_cents'] ?? 0)) / 100, 2, ',', '');
            $net = number_format(((int) ($document->totals['net_cents'] ?? 0)) / 100, 2, ',', '');
            $debitor = $document->customer?->debitor_account ?? $debitorDefault;
            $revenueAccount = $revenue19;
            $sign = $document->type === BillingDocumentType::CreditNote ? 'H' : 'S';
            $belegDate = $document->issue_date?->format('dmY') ?? now()->format('dmY');
            $number = $document->number ?? $document->id;
            $text = str_replace('"', '""', (string) ($document->customer_snapshot['display_name'] ?? 'Rechnung'));

            $lines[] = '"'.$net.'";"'.$sign.'";"EUR";"";"";"";"'.$debitor.'";"'.$revenueAccount.'";"";"'.$belegDate.'";"'.$number.'";"'.$text.'";""';
            $lines[] = '"'.$gross.'";"H";"EUR";"";"";"";"'.$bankAccount.'";"'.$debitor.'";"";"'.$belegDate.'";"'.$number.'";"Zahlungseingang";""';
        }

        foreach ($payments as $payment) {
            $amount = number_format($payment->amount_cents / 100, 2, ',', '');
            $debitor = $payment->document?->customer?->debitor_account ?? $debitorDefault;
            $belegDate = $payment->paid_at?->format('dmY') ?? now()->format('dmY');
            $number = $payment->document?->number ?? $payment->id;
            $lines[] = '"'.$amount.'";"S";"EUR";"";"";"";"'.$bankAccount.'";"'.$debitor.'";"";"'.$belegDate.'";"'.$number.'";"Zahlung";""';
        }

        return implode("\r\n", $lines)."\r\n";
    }

    private function lockPeriod(Company $company, string $periodKey, string $checksum): void
    {
        $settings = $company->settings ?? [];
        $datev = is_array($settings['datev'] ?? null) ? $settings['datev'] : [];
        $locked = is_array($datev['locked_periods'] ?? null) ? $datev['locked_periods'] : [];
        $locked[$periodKey] = [
            'exported_at' => now()->toIso8601String(),
            'checksum' => $checksum,
        ];
        $datev['locked_periods'] = $locked;
        $settings['datev'] = $datev;
        $company->update(['settings' => $settings]);
    }
}
