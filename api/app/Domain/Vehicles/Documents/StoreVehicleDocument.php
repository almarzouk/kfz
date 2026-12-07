<?php

namespace App\Domain\Vehicles\Documents;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class StoreVehicleDocument
{
    public function execute(
        Vehicle $vehicle,
        UploadedFile $file,
        string $title,
        string $category,
        ?User $uploader = null,
    ): VehicleDocument {
        $documentId = (string) Str::uuid7();
        $path = sprintf(
            '%s/vehicles/%s/%s/%s',
            $vehicle->company_id,
            $vehicle->id,
            $documentId,
            $this->safeFilename($file),
        );

        $storageDisk = (string) config('filesystems.uploads_disk', 'documents');

        Storage::disk($storageDisk)->put($path, $file->getContent());

        return VehicleDocument::query()->create([
            'id' => $documentId,
            'vehicle_id' => $vehicle->id,
            'title' => $title,
            'category' => $category,
            'disk' => $storageDisk,
            'path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize() ?: 0,
            'uploaded_by' => $uploader?->id,
        ]);
    }

    private function safeFilename(UploadedFile $file): string
    {
        $name = $file->getClientOriginalName();
        $sanitized = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'document.bin';

        return $sanitized !== '' ? $sanitized : 'document.bin';
    }
}
