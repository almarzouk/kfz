<?php

namespace App\Http\Controllers;

use App\Domain\Vehicles\Documents\StoreVehicleDocument;
use App\Domain\Vehicles\Documents\VehicleDocumentUrlGenerator;
use App\Http\Resources\Vehicles\VehicleDocumentResource;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class VehicleDocumentController extends Controller
{
    public function index(Vehicle $vehicle): AnonymousResourceCollection
    {
        $this->authorize('vehicles.view');

        $documents = $vehicle->documents()->orderByDesc('created_at')->get();

        return VehicleDocumentResource::collection($documents);
    }

    public function store(
        Request $request,
        Vehicle $vehicle,
        StoreVehicleDocument $storeDocument,
    ): JsonResponse {
        $this->authorize('vehicles.manage');

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'title' => ['required', 'string', 'max:120'],
            'category' => ['nullable', Rule::in([
                VehicleDocument::CATEGORY_FAHRZEUGSCHEIN,
                VehicleDocument::CATEGORY_HU_BERICHT,
                VehicleDocument::CATEGORY_OTHER,
            ])],
        ]);

        /** @var UploadedFile $file */
        $file = $validated['file'];

        $document = $storeDocument->execute(
            $vehicle,
            $file,
            $validated['title'],
            $validated['category'] ?? VehicleDocument::CATEGORY_OTHER,
            $this->staffUser($request),
        );

        return response()->json([
            'data' => new VehicleDocumentResource($document),
        ], 201);
    }

    public function download(
        Vehicle $vehicle,
        VehicleDocument $vehicleDocument,
        VehicleDocumentUrlGenerator $urlGenerator,
    ): JsonResponse {
        $this->authorize('vehicles.view');

        abort_if($vehicleDocument->vehicle_id !== $vehicle->id, 404);

        $signedUrl = $urlGenerator->temporaryDownloadUrl($vehicleDocument);

        return response()->json([
            'data' => [
                'url' => $signedUrl,
                'expires_at' => now()->addMinutes(15)->toIso8601String(),
                'filename' => $vehicleDocument->original_filename,
                'mime_type' => $vehicleDocument->mime_type,
            ],
            'meta' => [
                'direct_access_forbidden' => true,
            ],
        ]);
    }
}
