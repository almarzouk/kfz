<?php

namespace App\Http\Controllers;

use App\Domain\Inspections\Actions\CompleteInspectionReport;
use App\Domain\Inspections\Actions\CreateInspectionReport;
use App\Domain\Inspections\Actions\UpdateInspectionReport;
use App\Domain\Inspections\Pdf\RenderAnnahmeProtocol;
use App\Http\Resources\Inspections\InspectionReportResource;
use App\Models\InspectionReport;
use App\Models\User;
use App\Models\VehicleDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class InspectionReportController extends Controller
{
    public function store(Request $request, CreateInspectionReport $createInspectionReport): JsonResponse
    {
        $this->authorize('inspections.perform');

        $validated = $request->validate([
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'vehicle_id' => ['required', 'uuid', 'exists:vehicles,id'],
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
            'mileage_km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'fuel_level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'warning_lights' => ['nullable', 'array'],
            'warning_lights.*' => ['string', 'max:40'],
            'damages' => ['nullable', 'array'],
            'checklist' => ['nullable', 'array'],
            'valuables_confirmed' => ['nullable', 'boolean'],
            'loaner' => ['nullable', 'array'],
            'wishes' => ['nullable', 'string', 'max:4000'],
        ]);

        $actor = $request->user();

        if (! $actor instanceof User) {
            abort(401);
        }

        $report = $createInspectionReport->execute($validated, $actor);
        $report->load(['customer', 'vehicle', 'workOrder']);

        return (new InspectionReportResource($report))
            ->response()
            ->setStatusCode(201);
    }

    public function show(InspectionReport $inspectionReport): InspectionReportResource
    {
        $this->authorize('inspections.perform');

        $inspectionReport->load(['customer', 'vehicle', 'workOrder']);

        return new InspectionReportResource($inspectionReport);
    }

    public function update(
        Request $request,
        InspectionReport $inspectionReport,
        UpdateInspectionReport $updateInspectionReport,
    ): InspectionReportResource {
        $this->authorize('inspections.perform');

        $validated = $request->validate([
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
            'mileage_km' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'fuel_level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'warning_lights' => ['nullable', 'array'],
            'warning_lights.*' => ['string', 'max:40'],
            'damages' => ['nullable', 'array'],
            'checklist' => ['nullable', 'array'],
            'valuables_confirmed' => ['nullable', 'boolean'],
            'loaner' => ['nullable', 'array'],
            'wishes' => ['nullable', 'string', 'max:4000'],
            'signature_data' => ['nullable', 'string'],
        ]);

        $report = $updateInspectionReport->execute($inspectionReport, $validated, $this->staffUser($request));
        $report->load(['customer', 'vehicle', 'workOrder']);

        return new InspectionReportResource($report);
    }

    public function complete(
        InspectionReport $inspectionReport,
        CompleteInspectionReport $completeInspectionReport,
        Request $request,
    ): InspectionReportResource {
        $this->authorize('inspections.perform');

        $actor = $request->user();

        if (! $actor instanceof User) {
            abort(401);
        }

        $report = $completeInspectionReport->execute($inspectionReport, $actor);
        $report->load(['customer', 'vehicle', 'workOrder']);

        return new InspectionReportResource($report);
    }

    public function pdf(
        InspectionReport $inspectionReport,
        RenderAnnahmeProtocol $renderAnnahmeProtocol,
    ): StreamedResponse {
        $this->authorize('inspections.perform');

        if ($inspectionReport->pdf_document_id !== null) {
            $document = VehicleDocument::query()->whereKey($inspectionReport->pdf_document_id)->firstOrFail();
            /** @var VehicleDocument $document */

            return Storage::disk($document->disk)->response(
                $document->path,
                $document->original_filename,
                ['Content-Type' => $document->mime_type],
            );
        }

        $inspectionReport->load(['customer', 'vehicle', 'workOrder']);
        $pdfBytes = $renderAnnahmeProtocol->renderPdf($inspectionReport);

        return response()->streamDownload(
            static function () use ($pdfBytes): void {
                echo $pdfBytes;
            },
            'annahmeprotokoll.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
