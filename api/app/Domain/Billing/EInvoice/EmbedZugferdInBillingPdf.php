<?php

namespace App\Domain\Billing\EInvoice;

use App\Models\BillingDocumentFile;
use horstoeko\zugferd\ZugferdDocumentPdfMerger;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class EmbedZugferdInBillingPdf
{
    public function execute(BillingDocumentFile $pdfFile, BillingDocumentFile $xmlFile): BillingDocumentFile
    {
        $pdf = Storage::disk($pdfFile->disk)->get($pdfFile->path);
        $xml = Storage::disk($xmlFile->disk)->get($xmlFile->path);

        if (! is_string($pdf) || $pdf === '' || ! is_string($xml) || $xml === '') {
            throw new RuntimeException('ZUGFeRD-Einbettung: PDF oder XML fehlt.');
        }

        try {
            $hybridPdf = (new ZugferdDocumentPdfMerger($xml, $pdf))->downloadString();
        } catch (Throwable $throwable) {
            throw new RuntimeException('ZUGFeRD-PDF konnte nicht erstellt werden: '.$throwable->getMessage(), 0, $throwable);
        }

        Storage::disk($pdfFile->disk)->put($pdfFile->path, $hybridPdf);
        $pdfFile->update([
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($hybridPdf),
        ]);

        return $pdfFile->refresh();
    }
}
