<?php

namespace App\Domain\Inspections\Actions;

use App\Domain\Inspections\Events\InspectionCompleted;
use App\Domain\Inspections\Exceptions\InspectionReportCompletedException;
use App\Domain\Inspections\Media\StoreInspectionDocument;
use App\Domain\Inspections\Pdf\RenderAnnahmeProtocol;
use App\Domain\Inspections\States\InspectionReportStatus;
use App\Domain\Messaging\CommunicationLogger;
use App\Domain\Vehicles\Actions\RecordMileage;
use App\Domain\Vehicles\Events\MileageLogged;
use App\Domain\WorkOrders\Actions\CreateWorkOrder;
use App\Domain\WorkOrders\Actions\TransitionWorkOrderStatus;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Mail\InspectionProtocolMail;
use App\Models\Company;
use App\Models\InspectionReport;
use App\Models\MileageLog;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CompleteInspectionReport
{
    public function __construct(
        private readonly CreateWorkOrder $createWorkOrder,
        private readonly TransitionWorkOrderStatus $transitionWorkOrderStatus,
        private readonly RecordMileage $recordMileage,
        private readonly RenderAnnahmeProtocol $renderAnnahmeProtocol,
        private readonly StoreInspectionDocument $storeInspectionDocument,
        private readonly CommunicationLogger $communicationLogger,
    ) {}

    public function execute(InspectionReport $report, User $actor): InspectionReport
    {
        if ($report->isCompleted()) {
            throw InspectionReportCompletedException::alreadyCompleted();
        }

        if ($report->mileage_km === null) {
            throw ValidationException::withMessages([
                'mileage_km' => 'Kilometerstand ist erforderlich, um die Annahme abzuschließen.',
            ]);
        }

        $mileageKm = $report->mileage_km;

        return DB::transaction(function () use ($report, $actor, $mileageKm): InspectionReport {
            $report->refresh();
            $report->load(['customer', 'vehicle', 'workOrder']);

            $vehicle = $report->vehicle()->firstOrFail();
            /** @var Vehicle $vehicle */
            $company = Company::query()->findOrFail($report->company_id);
            /** @var Company $company */
            $workOrder = $this->resolveWorkOrder($report, $company, $actor);

            if (filled($report->wishes)) {
                $workOrder->update(['customer_wishes' => $report->wishes]);
            }

            $currentStatus = WorkOrderStatus::tryFrom($workOrder->status);

            if ($currentStatus !== null && $currentStatus->canTransitionTo(WorkOrderStatus::FahrzeugAngenommen)) {
                $this->transitionWorkOrderStatus->execute(
                    $workOrder,
                    WorkOrderStatus::FahrzeugAngenommen,
                    $actor,
                    'Dialogannahme abgeschlossen',
                );
            }

            $mileageResult = $this->recordMileage->execute(
                vehicle: $vehicle,
                km: $mileageKm,
                source: MileageLog::SOURCE_RECEPTION,
                actor: $actor,
            );

            MileageLogged::dispatch($mileageResult['log'], $vehicle);

            $pdfBytes = $this->renderAnnahmeProtocol->renderPdf($report);
            $pdfDocument = $this->storeInspectionDocument->storePdf($vehicle, $pdfBytes, $actor);

            $report->update([
                'work_order_id' => $workOrder->id,
                'status' => InspectionReportStatus::Completed->value,
                'pdf_document_id' => $pdfDocument->id,
                'completed_at' => now(),
                'signed_at' => $report->signed_at ?? now(),
            ]);

            $report->refresh()->load(['customer', 'vehicle', 'workOrder']);

            InspectionCompleted::dispatch($report);

            if (filled($report->customer?->email)) {
                $this->communicationLogger->sendMailable(
                    customer: $report->customer,
                    mailable: new InspectionProtocolMail(
                        report: $report,
                        pdfBytes: $pdfBytes,
                    ),
                    sender: $actor,
                    subject: 'Ihr Annahmeprotokoll – '.$vehicle->plate,
                    bodyPreview: 'Annahmeprotokoll als PDF im Anhang.',
                );
            }

            return $report;
        });
    }

    private function resolveWorkOrder(InspectionReport $report, Company $company, User $actor): WorkOrder
    {
        if ($report->work_order_id !== null) {
            $workOrder = WorkOrder::query()->whereKey($report->work_order_id)->firstOrFail();
            /** @var WorkOrder $workOrder */

            return $workOrder;
        }

        $workOrder = $this->createWorkOrder->execute($company, [
            'customer_id' => $report->customer_id,
            'vehicle_id' => $report->vehicle_id,
            'source' => 'walk_in',
            'customer_wishes' => $report->wishes,
            'internal_notes' => 'Erstellt durch Dialogannahme',
        ], $actor);

        $report->update(['work_order_id' => $workOrder->id]);

        return $workOrder;
    }
}
