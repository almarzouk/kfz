<?php

namespace App\Domain\WorkOrders\Media;

use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class StoreWorkOrderMedia
{
    public function execute(
        WorkOrder $workOrder,
        UploadedFile $file,
        string $kind,
        ?string $caption = null,
        bool $shareWithCustomer = false,
        ?User $takenBy = null,
    ): WorkOrderMedia {
        $mediaId = (string) Str::uuid7();
        $path = sprintf(
            '%s/work-orders/%s/%s/%s',
            $workOrder->company_id,
            $workOrder->id,
            $mediaId,
            $this->safeFilename($file),
        );

        $disk = (string) config('filesystems.uploads_disk', 'documents');

        Storage::disk($disk)->put($path, $file->getContent());

        return WorkOrderMedia::query()->create([
            'id' => $mediaId,
            'work_order_id' => $workOrder->id,
            'kind' => $kind,
            'caption' => $caption,
            'disk' => $disk,
            'path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => $file->getSize() ?: 0,
            'share_with_customer' => $shareWithCustomer,
            'taken_by' => $takenBy?->id,
            'created_at' => now(),
        ]);
    }

    private function safeFilename(UploadedFile $file): string
    {
        $name = $file->getClientOriginalName();
        $sanitized = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'media.bin';

        return $sanitized !== '' ? $sanitized : 'media.bin';
    }
}
