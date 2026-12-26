<?php

namespace App\Domain\Dashboard;

use App\Domain\Billing\Payments\ReceivablesAgingReport;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\Appointment;
use App\Models\AutomationExecution;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Payment;
use App\Models\RevenueAttribution;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkshopResource;
use Illuminate\Support\Carbon;

final class DashboardQuery
{
    public function __construct(
        private readonly ReceivablesAgingReport $receivablesAgingReport,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forCompany(Company $company, ?Carbon $asOf = null): array
    {
        $asOf ??= now();

        return [
            'kpis' => $this->kpis($company, $asOf),
            'automation' => $this->automation($company, $asOf),
            'today' => $this->today($company, $asOf),
            'utilization' => $this->utilization($company, $asOf),
            'recent_orders' => $this->recentOrders($company),
        ];
    }

    /**
     * Start and end of a German calendar day, in UTC like the database.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function localDay(Carbon $asOf, int $offset = 0): array
    {
        $start = $asOf->copy()->setTimezone(DashboardSeriesQuery::TIMEZONE)->startOfDay()->addDays($offset);

        return [$start->copy()->utc(), $start->copy()->addDay()->utc()];
    }

    /** @return array<string, mixed> */
    private function kpis(Company $company, Carbon $asOf): array
    {
        $monthStart = $asOf->copy()->startOfMonth();
        $prevMonthStart = $monthStart->copy()->subMonth();
        $prevMonthEnd = $monthStart->copy()->subDay();

        $revenueMtd = (int) Payment::query()
            ->where('company_id', $company->id)
            ->whereBetween('paid_at', [$monthStart->toDateString(), $asOf->toDateString()])
            ->sum('amount_cents');

        $revenuePrevMonth = (int) Payment::query()
            ->where('company_id', $company->id)
            ->whereBetween('paid_at', [$prevMonthStart->toDateString(), $prevMonthEnd->toDateString()])
            ->sum('amount_cents');

        $revenueChangePercent = $revenuePrevMonth > 0
            ? round((($revenueMtd - $revenuePrevMonth) / $revenuePrevMonth) * 100, 1)
            : null;

        $pendingItems = WorkOrderItem::query()
            ->where('company_id', $company->id)
            ->where('approval_status', WorkOrderItem::APPROVAL_PENDING)
            ->get(['id', 'created_at']);

        $urgentApprovals = $pendingItems->filter(
            fn (WorkOrderItem $item): bool => $item->created_at !== null
                && $item->created_at->lessThanOrEqualTo($asOf->copy()->subDays(3)),
        )->count();

        $aging = $this->receivablesAgingReport->forCompany($company, $asOf->copy()->startOfDay());
        $overdueBuckets = ['days_1_30', 'days_31_60', 'days_61_90', 'days_90_plus'];
        $overdueCents = 0;
        $overdueCount = 0;

        foreach ($overdueBuckets as $bucket) {
            $overdueCents += (int) ($aging['buckets'][$bucket]['open_cents'] ?? 0);
            $overdueCount += (int) ($aging['buckets'][$bucket]['count'] ?? 0);
        }

        [$todayStart, $todayEnd] = $this->localDay($asOf);

        $todayAppointments = Appointment::query()
            ->where('company_id', $company->id)
            ->where('starts_at', '<', $todayEnd)
            ->where('ends_at', '>', $todayStart)
            ->where('status', '!=', AppointmentStatus::Storniert->value)
            ->get(['id', 'status']);

        $openAppointments = $todayAppointments->filter(
            fn (Appointment $appointment): bool => in_array($appointment->status, AppointmentStatus::missedCandidates(), true),
        )->count();

        return [
            'revenue_mtd_cents' => $revenueMtd,
            'revenue_mtd_change_percent' => $revenueChangePercent,
            'open_approvals_count' => $pendingItems->count(),
            'open_approvals_urgent_count' => $urgentApprovals,
            'overdue_invoices_cents' => $overdueCents,
            'overdue_invoices_count' => $overdueCount,
            'today_appointments_count' => $todayAppointments->count(),
            'today_appointments_open_count' => $openAppointments,
            'open_work_orders_count' => WorkOrder::query()
                ->where('company_id', $company->id)
                ->whereNotIn('status', [
                    WorkOrderStatus::Abgeschlossen->value,
                    WorkOrderStatus::Storniert->value,
                    WorkOrderStatus::Abgelehnt->value,
                ])
                ->count(),
            'open_invoices_count' => BillingDocument::query()
                ->where('company_id', $company->id)
                ->where('type', BillingDocumentType::Invoice)
                ->whereIn('status', [
                    BillingDocumentStatus::Finalized,
                    BillingDocumentStatus::Sent,
                    BillingDocumentStatus::Overdue,
                    BillingDocumentStatus::PartiallyPaid,
                ])
                ->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function automation(Company $company, Carbon $asOf): array
    {
        $attributedRevenue = (int) RevenueAttribution::query()
            ->where('company_id', $company->id)
            ->sum('amount_cents');

        $attributedRevenueMtd = (int) RevenueAttribution::query()
            ->where('company_id', $company->id)
            ->where('created_at', '>=', $asOf->copy()->startOfMonth())
            ->sum('amount_cents');

        $nextExecutions = AutomationExecution::query()
            ->with(['occurrence.rule'])
            ->where('company_id', $company->id)
            ->where('status', AutomationExecution::STATUS_PLANNED)
            ->where('planned_at', '>=', $asOf)
            ->orderBy('planned_at')
            ->limit(5)
            ->get();

        return [
            'attributed_revenue_cents' => $attributedRevenue,
            'attributed_revenue_mtd_cents' => $attributedRevenueMtd,
            'next_sends_count' => AutomationExecution::query()
                ->where('company_id', $company->id)
                ->where('status', AutomationExecution::STATUS_PLANNED)
                ->where('action', 'message.send')
                ->where('planned_at', '>=', $asOf)
                ->count(),
            'next_sends' => $nextExecutions->map(fn (AutomationExecution $execution): array => [
                'id' => $execution->id,
                'planned_at' => $execution->planned_at?->toIso8601String(),
                'recipe_name' => $execution->occurrence?->rule?->name,
                'channel' => is_array($execution->params) ? ($execution->params['channel'] ?? null) : null,
            ])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function today(Company $company, Carbon $asOf): array
    {
        [$todayStart, $todayEnd] = $this->localDay($asOf);

        $appointments = Appointment::query()
            ->with(['customer', 'vehicle'])
            ->where('company_id', $company->id)
            ->where('starts_at', '<', $todayEnd)
            ->where('ends_at', '>', $todayStart)
            ->where('status', '!=', AppointmentStatus::Storniert->value)
            ->orderBy('starts_at')
            ->limit(10)
            ->get()
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'starts_at' => $appointment->starts_at?->toIso8601String(),
                'ends_at' => $appointment->ends_at?->toIso8601String(),
                'title' => $appointment->title,
                'status' => $appointment->status,
                'customer_name' => $appointment->customer ? CustomerDisplayName::for($appointment->customer) : null,
                'vehicle_plate' => $appointment->vehicle?->plate,
            ])
            ->values()
            ->all();

        $readyForPickup = WorkOrder::query()
            ->with(['customer', 'vehicle'])
            ->where('company_id', $company->id)
            ->where('status', WorkOrderStatus::FertigZurAbholung->value)
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get()
            ->map(fn (WorkOrder $workOrder): array => [
                'id' => $workOrder->id,
                'number' => $workOrder->number,
                'customer_name' => $workOrder->customer ? CustomerDisplayName::for($workOrder->customer) : null,
                'vehicle_plate' => $workOrder->vehicle?->plate,
                'vehicle_model' => trim(($workOrder->vehicle->brand ?? '').' '.($workOrder->vehicle->model ?? '')),
                'vehicle_color' => $workOrder->vehicle?->color,
            ])
            ->values()
            ->all();

        return [
            'appointments' => $appointments,
            'ready_for_pickup' => $readyForPickup,
        ];
    }

    /** @return array<string, mixed> */
    private function utilization(Company $company, Carbon $asOf): array
    {
        $resourceCount = max(1, WorkshopResource::query()->where('company_id', $company->id)->count());
        $dailyCapacityMinutes = $resourceCount * 8 * 60;
        $days = [];

        for ($offset = 0; $offset < 7; $offset++) {
            [$day, $dayEnd] = $this->localDay($asOf, $offset);

            $bookedMinutes = (int) Appointment::query()
                ->where('company_id', $company->id)
                ->where('starts_at', '<', $dayEnd)
                ->where('ends_at', '>', $day)
                ->whereNotIn('status', [AppointmentStatus::Storniert->value, AppointmentStatus::NoShow->value])
                ->get(['starts_at', 'ends_at'])
                ->sum(function (Appointment $appointment) use ($day, $dayEnd): int {
                    $start = $appointment->starts_at->greaterThan($day) ? $appointment->starts_at : $day;
                    $end = $appointment->ends_at->lessThan($dayEnd) ? $appointment->ends_at : $dayEnd;

                    return max(0, (int) $start->diffInMinutes($end));
                });

            $days[] = [
                'date' => $day->copy()->setTimezone(DashboardSeriesQuery::TIMEZONE)->toDateString(),
                'booked_minutes' => $bookedMinutes,
                'capacity_minutes' => $dailyCapacityMinutes,
                'utilization_percent' => $dailyCapacityMinutes > 0
                    ? min(100, round(($bookedMinutes / $dailyCapacityMinutes) * 100))
                    : 0,
            ];
        }

        return ['days' => $days];
    }

    /** @return list<array<string, mixed>> */
    private function recentOrders(Company $company): array
    {
        return array_values(WorkOrder::query()
            ->with(['customer', 'vehicle', 'items'])
            ->where('company_id', $company->id)
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(function (WorkOrder $workOrder): array {
                $status = WorkOrderStatus::tryFrom($workOrder->status);
                $grossCents = is_array($workOrder->totals) ? (int) ($workOrder->totals['gross_cents'] ?? 0) : 0;

                return [
                    'id' => $workOrder->id,
                    'number' => $workOrder->number,
                    'status' => $workOrder->status,
                    'status_label' => $status?->label(),
                    'customer_name' => $workOrder->customer ? CustomerDisplayName::for($workOrder->customer) : null,
                    'vehicle_plate' => $workOrder->vehicle?->plate,
                    'vehicle_model' => trim(($workOrder->vehicle->brand ?? '').' '.($workOrder->vehicle->model ?? '')),
                    'vehicle_color' => $workOrder->vehicle?->color,
                    'gross_cents' => $grossCents,
                    'has_pending_approval' => $workOrder->items->contains(
                        fn ($item): bool => $item->approval_status === WorkOrderItem::APPROVAL_PENDING,
                    ),
                ];
            })
            ->all());
    }
}
