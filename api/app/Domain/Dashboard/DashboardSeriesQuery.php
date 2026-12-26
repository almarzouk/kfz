<?php

namespace App\Domain\Dashboard;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Scheduling\States\AppointmentStatus;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\Appointment;
use App\Models\Company;
use App\Models\Payment;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkshopResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Chart data for the workshop dashboard: money received, orders in and out,
 * use of the lifts and the orders per station. Read-only.
 */
final class DashboardSeriesQuery
{
    public const RANGES = ['7d', '30d', '90d', '12m'];

    /** Days and hours of a workshop are local, the database is UTC. */
    public const TIMEZONE = 'Europe/Berlin';

    private const APPROVAL_LIMIT = 12;

    /** @return array<string, mixed> */
    public function forCompany(Company $company, string $range, ?Carbon $asOf = null, bool $withMoney = true): array
    {
        $now = ($asOf ?? now())->copy()->setTimezone(self::TIMEZONE);
        [$bucket, $starts] = $this->buckets($range, $now);

        $from = $starts[0];
        $end = $now->copy()->startOfDay()->addDay();
        $days = (int) round($from->diffInDays($end));
        $previousFrom = $bucket === 'month' ? $from->copy()->subYear() : $from->copy()->subDays($days);

        return [
            'range' => $range,
            'bucket' => $bucket,
            'from' => $from->toDateString(),
            'to' => $now->toDateString(),
            'previous_from' => $previousFrom->toDateString(),
            'revenue' => $withMoney ? $this->revenue($company, $starts, $end, $previousFrom, $bucket) : [],
            'by_method' => $withMoney ? $this->revenueByMethod($company, $from, $end) : [],
            'orders' => $this->orders($company, $starts, $end),
            'lifts' => $this->lifts($company, $from, $end),
            'services' => $this->services($company, $from, $end),
            'pipeline' => $this->pipeline($company),
            'approvals' => $this->approvals($company),
        ];
    }

    /** @return array{0: string, 1: non-empty-list<Carbon>} */
    private function buckets(string $range, Carbon $now): array
    {
        $today = $now->copy()->startOfDay();

        if ($range === '12m') {
            $first = $today->copy()->startOfMonth()->subMonths(11);

            return ['month', array_map(fn (int $i): Carbon => $first->copy()->addMonths($i), range(0, 11))];
        }

        if ($range === '90d') {
            $first = $today->copy()->startOfWeek()->subWeeks(12);

            return ['week', array_map(fn (int $i): Carbon => $first->copy()->addWeeks($i), range(0, 12))];
        }

        $count = $range === '7d' ? 7 : 30;
        $first = $today->copy()->subDays($count - 1);

        return ['day', array_map(fn (int $i): Carbon => $first->copy()->addDays($i), range(0, $count - 1))];
    }

    /**
     * @param  non-empty-list<Carbon>  $starts
     * @return list<array{start: string, end: string, cents: int, previous_cents: int}>
     */
    private function revenue(Company $company, array $starts, Carbon $end, Carbon $previousFrom, string $bucket): array
    {
        $shiftDays = (int) round($previousFrom->diffInDays($starts[0]));
        $current = array_fill(0, count($starts), 0);
        $previous = $current;

        Payment::query()
            ->where('company_id', $company->id)
            ->where('paid_at', '>=', $previousFrom->toDateString())
            ->where('paid_at', '<', $end->toDateString())
            ->get(['paid_at', 'amount_cents'])
            ->each(function (Payment $payment) use (&$current, &$previous, $starts, $end, $shiftDays, $bucket): void {
                $day = Carbon::parse($payment->paid_at->toDateString(), self::TIMEZONE);

                if ($day->greaterThanOrEqualTo($starts[0])) {
                    $current[$this->indexOf($day, $starts)] += (int) $payment->amount_cents;

                    return;
                }

                $shifted = $bucket === 'month' ? $day->copy()->addYear() : $day->copy()->addDays($shiftDays);

                if ($shifted->lessThan($end)) {
                    $previous[$this->indexOf($shifted, $starts)] += (int) $payment->amount_cents;
                }
            });

        return array_map(fn (int $i): array => [
            'start' => $starts[$i]->toDateString(),
            'end' => ($starts[$i + 1] ?? $end)->copy()->subDay()->toDateString(),
            'cents' => $current[$i],
            'previous_cents' => $previous[$i],
        ], array_keys($starts));
    }

    /** @return list<array{method: string, cents: int, count: int}> */
    private function revenueByMethod(Company $company, Carbon $from, Carbon $end): array
    {
        return array_values(Payment::query()
            ->where('company_id', $company->id)
            ->where('paid_at', '>=', $from->toDateString())
            ->where('paid_at', '<', $end->toDateString())
            ->get(['method', 'amount_cents'])
            ->groupBy('method')
            ->map(fn ($payments, $method): array => [
                'method' => (string) $method,
                'cents' => (int) $payments->sum('amount_cents'),
                'count' => $payments->count(),
            ])
            ->sortByDesc('cents')
            ->all());
    }

    /**
     * @param  non-empty-list<Carbon>  $starts
     * @return list<array{start: string, end: string, received: int, completed: int}>
     */
    private function orders(Company $company, array $starts, Carbon $end): array
    {
        $received = array_fill(0, count($starts), 0);
        $completed = $received;
        $fromUtc = $starts[0]->copy()->utc();
        $endUtc = $end->copy()->utc();

        WorkOrder::query()
            ->where('company_id', $company->id)
            ->where(fn (Builder $query) => $query
                ->whereBetween('created_at', [$fromUtc, $endUtc])
                ->orWhereBetween('completed_at', [$fromUtc, $endUtc]))
            ->get(['id', 'created_at', 'completed_at'])
            ->each(function (WorkOrder $order) use (&$received, &$completed, $starts, $end): void {
                foreach ([['created_at', &$received], ['completed_at', &$completed]] as [$column, &$target]) {
                    $moment = $order->getAttribute($column)?->copy()->setTimezone(self::TIMEZONE);

                    if ($moment !== null && $moment->greaterThanOrEqualTo($starts[0]) && $moment->lessThan($end)) {
                        $target[$this->indexOf($moment, $starts)]++;
                    }
                }
            });

        return array_map(fn (int $i): array => [
            'start' => $starts[$i]->toDateString(),
            'end' => ($starts[$i + 1] ?? $end)->copy()->subDay()->toDateString(),
            'received' => $received[$i],
            'completed' => $completed[$i],
        ], array_keys($starts));
    }

    /**
     * Booked time against eight hours per working day (Monday to Friday).
     *
     * @return list<array{resource_id: string, name: string, booked_minutes: int, capacity_minutes: int, visits: int, percent: int}>
     */
    private function lifts(Company $company, Carbon $from, Carbon $end): array
    {
        $workingDays = 0;

        for ($day = $from->copy(); $day->lessThan($end); $day->addDay()) {
            $workingDays += $day->isWeekday() ? 1 : 0;
        }

        $booked = $this->appointmentsBetween($company, $from, $end)
            ->whereNotNull('resource_id')
            ->get(['resource_id', 'starts_at', 'ends_at'])
            ->groupBy('resource_id');
        $capacity = max(1, $workingDays) * 8 * 60;

        return array_values(WorkshopResource::query()
            ->where('company_id', $company->id)
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'capacity'])
            ->map(function (WorkshopResource $resource) use ($booked, $capacity): array {
                $appointments = $booked->get($resource->id) ?? collect();
                $minutes = (int) $appointments->sum(
                    fn (Appointment $appointment): int => max(0, (int) $appointment->starts_at->diffInMinutes($appointment->ends_at)),
                );
                $total = $capacity * max(1, (int) $resource->capacity);

                return [
                    'resource_id' => $resource->id,
                    'name' => $resource->name,
                    'booked_minutes' => $minutes,
                    'capacity_minutes' => $total,
                    'visits' => $appointments->count(),
                    'percent' => (int) round($minutes / $total * 100),
                ];
            })
            ->all());
    }

    /** @return list<array{service_type: string, count: int, minutes: int}> */
    private function services(Company $company, Carbon $from, Carbon $end): array
    {
        return array_values($this->appointmentsBetween($company, $from, $end)
            ->get(['service_type', 'starts_at', 'ends_at'])
            ->groupBy(fn (Appointment $appointment): string => $appointment->service_type ?: 'service')
            ->map(fn ($appointments, $type): array => [
                'service_type' => (string) $type,
                'count' => $appointments->count(),
                'minutes' => (int) $appointments->sum(
                    fn (Appointment $appointment): int => max(0, (int) $appointment->starts_at->diffInMinutes($appointment->ends_at)),
                ),
            ])
            ->sortByDesc('count')
            ->all());
    }

    /** @return Builder<Appointment> */
    private function appointmentsBetween(Company $company, Carbon $from, Carbon $end): Builder
    {
        return Appointment::query()
            ->where('company_id', $company->id)
            ->where('starts_at', '>=', $from->copy()->utc())
            ->where('starts_at', '<', $end->copy()->utc())
            ->whereNotIn('status', [AppointmentStatus::Storniert->value, AppointmentStatus::NoShow->value]);
    }

    /**
     * Every open status in the order of the workshop, also when it is empty.
     *
     * @return list<array{status: string, label: string, count: int, gross_cents: int, oldest_at: string|null}>
     */
    private function pipeline(Company $company): array
    {
        $open = array_values(array_filter(
            WorkOrderStatus::cases(),
            static fn (WorkOrderStatus $status): bool => ! $status->isTerminal(),
        ));

        $orders = WorkOrder::query()
            ->where('company_id', $company->id)
            ->whereIn('status', array_map(static fn (WorkOrderStatus $status): string => $status->value, $open))
            ->get(['id', 'status', 'totals', 'created_at'])
            ->groupBy('status');

        return array_map(function (WorkOrderStatus $status) use ($orders): array {
            $group = $orders->get($status->value) ?? collect();

            return [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => $group->count(),
                'gross_cents' => (int) $group->sum(
                    fn (WorkOrder $order): int => is_array($order->totals) ? (int) ($order->totals['gross_cents'] ?? 0) : 0,
                ),
                'oldest_at' => $group->min('created_at')?->toIso8601String(),
            ];
        }, $open);
    }

    /**
     * Orders with positions that still wait for the customer, longest first.
     *
     * @return list<array<string, mixed>>
     */
    private function approvals(Company $company): array
    {
        return array_values(WorkOrder::query()
            ->with([
                'customer',
                'vehicle',
                'statusEvents',
                'items' => fn ($query) => $query->where('approval_status', WorkOrderItem::APPROVAL_PENDING),
            ])
            ->where('company_id', $company->id)
            ->whereNotIn('status', array_map(
                static fn (WorkOrderStatus $status): string => $status->value,
                array_filter(WorkOrderStatus::cases(), static fn (WorkOrderStatus $status): bool => $status->isTerminal()),
            ))
            ->whereHas('items', fn (Builder $query) => $query->where('approval_status', WorkOrderItem::APPROVAL_PENDING))
            ->get()
            ->map(fn (WorkOrder $order): array => [
                'id' => $order->id,
                'number' => $order->number,
                'status' => $order->status,
                'customer_name' => $order->customer ? CustomerDisplayName::for($order->customer) : null,
                'vehicle_plate' => $order->vehicle?->plate,
                'vehicle_model' => trim(($order->vehicle->brand ?? '').' '.($order->vehicle->model ?? '')),
                'vehicle_color' => $order->vehicle?->color,
                'positions' => $order->items->count(),
                'gross_cents' => is_array($order->totals) ? (int) ($order->totals['gross_cents'] ?? 0) : 0,
                // The customer waits since the last step of the order, usually the sent estimate.
                'waiting_since' => ($order->statusEvents->max('created_at') ?? $order->items->min('created_at'))?->toIso8601String(),
            ])
            ->sortBy('waiting_since')
            ->take(self::APPROVAL_LIMIT)
            ->all());
    }

    /** @param  non-empty-list<Carbon>  $starts */
    private function indexOf(Carbon $moment, array $starts): int
    {
        $index = 0;

        foreach ($starts as $i => $start) {
            if ($moment->greaterThanOrEqualTo($start)) {
                $index = $i;
            }
        }

        return $index;
    }
}
