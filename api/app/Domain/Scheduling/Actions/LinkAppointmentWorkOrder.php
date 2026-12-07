<?php

namespace App\Domain\Scheduling\Actions;

use App\Domain\WorkOrders\Actions\TransitionWorkOrderStatus;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\Appointment;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

final class LinkAppointmentWorkOrder
{
    public function __construct(private readonly TransitionWorkOrderStatus $transitionWorkOrderStatus) {}

    public function execute(Appointment $appointment, WorkOrder $workOrder): Appointment
    {
        return DB::transaction(function () use ($appointment, $workOrder): Appointment {
            abort_if(
                $workOrder->company_id !== $appointment->company_id,
                404,
            );

            $appointment->work_order_id = $workOrder->id;
            $appointment->customer_id = $appointment->customer_id ?? $workOrder->customer_id;
            $appointment->vehicle_id = $appointment->vehicle_id ?? $workOrder->vehicle_id;
            $appointment->save();

            $workOrder->scheduled_at = $appointment->starts_at;
            $workOrder->save();

            if ($workOrder->status === WorkOrderStatus::Anfrage->value) {
                $this->transitionWorkOrderStatus->execute(
                    $workOrder,
                    WorkOrderStatus::TerminGeplant,
                );
            }

            return $appointment->refresh();
        });
    }
}
