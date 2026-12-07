<?php

namespace App\Domain\Automation\Schedules;

use App\Domain\Inventory\Actions\ConsumeWorkOrderParts;
use App\Domain\WorkOrders\Actions\TransitionWorkOrderStatus;
use App\Domain\WorkOrders\Events\WorkOrderCompleted;
use App\Domain\WorkOrders\Exceptions\WorkOrderTransitionException;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class CompleteWorkOrder
{
    public function __construct(
        private readonly TransitionWorkOrderStatus $transitionWorkOrderStatus,
        private readonly RecordServiceRecords $recordServiceRecords,
        private readonly ServiceTypeDetector $serviceTypeDetector,
        private readonly ConsumeWorkOrderParts $consumeWorkOrderParts,
    ) {}

    /**
     * @param  list<string>  $serviceTypes
     * @return array{
     *     work_order: WorkOrder,
     *     service_records: list<ServiceRecord>,
     *     detected_service_types: list<array<string, mixed>>
     * }
     */
    public function execute(
        WorkOrder $workOrder,
        array $serviceTypes,
        ?User $actor = null,
        ?Carbon $performedAt = null,
        ?int $mileageKm = null,
        ?string $note = null,
    ): array {
        if ($workOrder->status !== WorkOrderStatus::FertigZurAbholung->value) {
            throw WorkOrderTransitionException::illegal(
                $workOrder->status,
                WorkOrderStatus::Abgeschlossen->value,
            );
        }

        return DB::transaction(function () use ($workOrder, $serviceTypes, $actor, $performedAt, $mileageKm, $note): array {
            $workOrder = $this->transitionWorkOrderStatus->execute(
                $workOrder,
                WorkOrderStatus::Abgeschlossen,
                $actor,
                $note,
            );

            $records = $this->recordServiceRecords->execute(
                $workOrder,
                $serviceTypes,
                $performedAt,
                $mileageKm,
            );

            WorkOrderCompleted::dispatch($workOrder->fresh(['customer', 'vehicle', 'items']));

            $this->consumeWorkOrderParts->execute($workOrder->fresh(['items']), $actor);

            return [
                'work_order' => $workOrder->fresh(['customer', 'vehicle', 'statusEvents']),
                'service_records' => $records,
                'detected_service_types' => $this->serviceTypeDetector->detectForWorkOrder(
                    $workOrder->loadMissing('items'),
                ),
            ];
        });
    }

    /**
     * @return array{
     *     detected_service_types: list<array<string, mixed>>,
     *     nudge_no_services: bool,
     *     allowed_service_types: list<array{value: string, label: string}>
     * }
     */
    public function preview(WorkOrder $workOrder): array
    {
        $workOrder->loadMissing('items');
        $detected = $this->serviceTypeDetector->detectForWorkOrder($workOrder);

        return [
            'detected_service_types' => $detected,
            'nudge_no_services' => $detected === [],
            'allowed_service_types' => array_map(
                static fn (ServiceType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ],
                ServiceType::cases(),
            ),
        ];
    }
}
