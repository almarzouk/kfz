<?php

namespace App\Domain\WorkOrders\Media;

use App\Models\WorkOrderMedia;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class WorkOrderMediaUrlGenerator
{
    public function temporaryDownloadUrl(WorkOrderMedia $media, int $minutes = 15): string
    {
        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->path)) {
            throw new RuntimeException('Media file is missing.');
        }

        return $disk->temporaryUrl(
            $media->path,
            now()->addMinutes($minutes),
        );
    }
}
