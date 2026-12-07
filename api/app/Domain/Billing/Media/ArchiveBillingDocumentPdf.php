<?php

namespace App\Domain\Billing\Media;

use App\Domain\Billing\Pdf\RenderBillingDocument;
use App\Models\BillingDocument;
use App\Models\BillingDocumentFile;
use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class ArchiveBillingDocumentPdf
{
    public function __construct(private readonly RenderBillingDocument $renderBillingDocument) {}

    public function archive(BillingDocument $document, ?Company $company = null): BillingDocumentFile
    {
        $existing = BillingDocumentFile::query()
            ->where('document_id', $document->id)
            ->where('kind', BillingDocumentFile::KIND_PDF)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $pdfBytes = $this->renderBillingDocument->renderPdf($document, $company);
        $fileId = (string) Str::uuid7();
        $filename = ($document->number ?? 'entwurf').'.pdf';
        $path = sprintf(
            '%s/billing/%s/%s/%s',
            $document->company_id,
            $document->id,
            $fileId,
            $filename,
        );

        $disk = 'invoices_archive';
        Storage::disk($disk)->put($path, $pdfBytes);

        return BillingDocumentFile::query()->create([
            'id' => $fileId,
            'document_id' => $document->id,
            'kind' => BillingDocumentFile::KIND_PDF,
            'disk' => $disk,
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($pdfBytes),
        ]);
    }

    public function read(BillingDocument $document): string
    {
        $file = $this->resolvePdfFile($document);

        $contents = Storage::disk($file->disk)->get($file->path);

        if (! is_string($contents) || $contents === '') {
            throw new RuntimeException('Archiviertes PDF konnte nicht gelesen werden.');
        }

        return $contents;
    }

    public function resolvePdfFile(BillingDocument $document): BillingDocumentFile
    {
        if ($document->pdf_media_id !== null) {
            $file = BillingDocumentFile::query()->whereKey($document->pdf_media_id)->first();

            if ($file !== null) {
                return $file;
            }
        }

        return BillingDocumentFile::query()
            ->where('document_id', $document->id)
            ->where('kind', BillingDocumentFile::KIND_PDF)
            ->firstOrFail();
    }
}
