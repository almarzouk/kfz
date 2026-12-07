<?php

namespace App\Domain\Vehicles\Documents;

use App\Models\VehicleDocument;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class VehicleDocumentUrlGenerator
{
    public function temporaryDownloadUrl(VehicleDocument $document, int $minutes = 15): string
    {
        $disk = Storage::disk($document->disk);

        if (! $disk->exists($document->path)) {
            throw new RuntimeException('Document file is missing.');
        }

        return $disk->temporaryUrl(
            $document->path,
            now()->addMinutes($minutes),
        );
    }

    public function directObjectUrl(VehicleDocument $document): ?string
    {
        $diskConfig = config('filesystems.disks.'.$document->disk);

        if (! is_array($diskConfig)) {
            return null;
        }

        if (($diskConfig['driver'] ?? null) !== 's3') {
            return null;
        }

        $endpoint = rtrim((string) ($diskConfig['endpoint'] ?? ''), '/');
        $bucket = (string) ($diskConfig['bucket'] ?? '');

        if ($endpoint === '' || $bucket === '') {
            return null;
        }

        return $endpoint.'/'.$bucket.'/'.$document->path;
    }
}
