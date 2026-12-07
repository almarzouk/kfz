<?php

namespace App\Domain\Vehicles\Support;

use Illuminate\Support\Carbon;

final class ServiceDueDateFormatter
{
    /**
     * @return array{
     *     date: string,
     *     days_until: int,
     *     label: string,
     *     status: string
     * }|null
     */
    public function format(?Carbon $nextDueAt, ?string $serviceLabel = null): ?array
    {
        if ($nextDueAt === null) {
            return null;
        }

        $prefix = $serviceLabel ?? 'Service';
        $today = now()->startOfDay();
        $dueDate = $nextDueAt->copy()->startOfDay();
        $daysUntil = (int) $today->diffInDays($dueDate, false);

        if ($daysUntil < 0) {
            $overdueDays = abs($daysUntil);
            $label = $overdueDays === 1
                ? "{$prefix} überfällig seit 1 Tag"
                : "{$prefix} überfällig seit {$overdueDays} Tagen";
            $status = 'overdue';
        } elseif ($daysUntil === 0) {
            $label = "{$prefix} fällig heute";
            $status = 'due_today';
        } elseif ($daysUntil <= 30) {
            $label = $daysUntil === 1
                ? "{$prefix} fällig in 1 Tag"
                : "{$prefix} fällig in {$daysUntil} Tagen";
            $status = 'due_soon';
        } elseif ($daysUntil <= 62) {
            $months = max(1, (int) round($daysUntil / 30));
            $label = $months === 1
                ? "{$prefix} fällig in ca. 1 Monat"
                : "{$prefix} fällig in ca. {$months} Monaten";
            $status = 'upcoming';
        } else {
            $months = max(2, (int) round($daysUntil / 30));
            $label = "{$prefix} fällig in ca. {$months} Monaten";
            $status = 'ok';
        }

        return [
            'date' => $dueDate->toDateString(),
            'days_until' => $daysUntil,
            'label' => $label,
            'status' => $status,
        ];
    }
}
