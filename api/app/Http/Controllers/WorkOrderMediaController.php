<?php

namespace App\Http\Controllers;

use App\Domain\WorkOrders\Media\StoreWorkOrderMedia;
use App\Domain\WorkOrders\Media\WorkOrderMediaUrlGenerator;
use App\Http\Resources\WorkOrders\WorkOrderMediaResource;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class WorkOrderMediaController extends Controller
{
    public function index(WorkOrder $workOrder): AnonymousResourceCollection
    {
        $this->authorize('work_orders.view');

        return WorkOrderMediaResource::collection(
            $workOrder->media()->orderByDesc('created_at')->get(),
        );
    }

    public function store(
        Request $request,
        WorkOrder $workOrder,
        StoreWorkOrderMedia $storeMedia,
    ): JsonResponse {
        $this->authorize('work_orders.update_status');

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,mov,webm', 'max:20480'],
            'kind' => ['nullable', Rule::in([
                WorkOrderMedia::KIND_FINDING,
                WorkOrderMedia::KIND_BEFORE,
                WorkOrderMedia::KIND_AFTER,
                WorkOrderMedia::KIND_DAMAGE,
                WorkOrderMedia::KIND_VIDEO,
            ])],
            'caption' => ['nullable', 'string', 'max:500'],
            'share_with_customer' => ['nullable', 'boolean'],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];
        $mime = $file->getMimeType() ?? '';
        $kind = $validated['kind'] ?? $this->inferKind($mime);

        $media = $storeMedia->execute(
            $workOrder,
            $file,
            $kind,
            $validated['caption'] ?? null,
            (bool) ($validated['share_with_customer'] ?? false),
            $this->staffUser($request),
        );

        return response()->json([
            'data' => new WorkOrderMediaResource($media),
        ], 201);
    }

    public function update(Request $request, WorkOrder $workOrder, WorkOrderMedia $workOrderMedia): JsonResponse
    {
        $this->authorize('work_orders.update_status');

        abort_if($workOrderMedia->work_order_id !== $workOrder->id, 404);

        $validated = $request->validate([
            'caption' => ['sometimes', 'nullable', 'string', 'max:500'],
            'share_with_customer' => ['sometimes', 'boolean'],
            'kind' => ['sometimes', Rule::in([
                WorkOrderMedia::KIND_FINDING,
                WorkOrderMedia::KIND_BEFORE,
                WorkOrderMedia::KIND_AFTER,
                WorkOrderMedia::KIND_DAMAGE,
                WorkOrderMedia::KIND_VIDEO,
            ])],
        ]);

        $workOrderMedia->fill($validated);
        $workOrderMedia->save();

        return response()->json([
            'data' => new WorkOrderMediaResource($workOrderMedia),
        ]);
    }

    public function download(
        WorkOrder $workOrder,
        WorkOrderMedia $workOrderMedia,
        WorkOrderMediaUrlGenerator $urlGenerator,
    ): JsonResponse {
        $this->authorize('work_orders.view');

        abort_if($workOrderMedia->work_order_id !== $workOrder->id, 404);

        $signedUrl = $urlGenerator->temporaryDownloadUrl($workOrderMedia);

        return response()->json([
            'data' => [
                'url' => $signedUrl,
                'expires_at' => now()->addMinutes(15)->toIso8601String(),
                'filename' => $workOrderMedia->original_filename,
                'mime_type' => $workOrderMedia->mime_type,
            ],
            'meta' => [
                'direct_access_forbidden' => true,
            ],
        ]);
    }

    private function inferKind(string $mime): string
    {
        if (str_starts_with($mime, 'video/')) {
            return WorkOrderMedia::KIND_VIDEO;
        }

        return WorkOrderMedia::KIND_FINDING;
    }
}
