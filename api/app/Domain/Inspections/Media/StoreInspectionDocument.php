<?php

namespace App\Domain\Inspections\Media;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class StoreInspectionDocument
{
    public function storePdf(Vehicle $vehicle, string $pdfBytes, ?User $uploader = null): VehicleDocument
    {
        return $this->storeBinary(
            vehicle: $vehicle,
            bytes: $pdfBytes,
            title: 'Annahmeprotokoll',
            category: VehicleDocument::CATEGORY_ANNAHMEPROTOKOLL,
            originalFilename: 'annahmeprotokoll.pdf',
            mimeType: 'application/pdf',
            uploader: $uploader,
        );
    }

    public function storeSignature(Vehicle $vehicle, string $pngBytes, ?User $uploader = null): VehicleDocument
    {
        return $this->storeBinary(
            vehicle: $vehicle,
            bytes: $pngBytes,
            title: 'Unterschrift Annahme',
            category: VehicleDocument::CATEGORY_OTHER,
            originalFilename: 'unterschrift.png',
            mimeType: 'image/png',
            uploader: $uploader,
        );
    }

    private function storeBinary(
        Vehicle $vehicle,
        string $bytes,
        string $title,
        string $category,
        string $originalFilename,
        string $mimeType,
        ?User $uploader = null,
    ): VehicleDocument {
        $documentId = (string) Str::uuid7();
        $path = sprintf(
            '%s/vehicles/%s/%s/%s',
            $vehicle->company_id,
            $vehicle->id,
            $documentId,
            $originalFilename,
        );

        $disk = (string) config('filesystems.uploads_disk', 'documents');
        Storage::disk($disk)->put($path, $bytes);

        return VehicleDocument::query()->create([
            'id' => $documentId,
            'vehicle_id' => $vehicle->id,
            'title' => $title,
            'category' => $category,
            'disk' => $disk,
            'path' => $path,
            'original_filename' => $originalFilename,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($bytes),
            'uploaded_by' => $uploader?->id,
        ]);
    }
}
