<?php

namespace App\Domain\Vehicles\Support;

use Illuminate\Support\Carbon;

final class HuDueDateFormatter
{
    /**
     * @return array{
     *     date: string,
     *     days_until: int,
     *     label: string,
     *     status: string
     * }|null
     */
    public function format(?Carbon $nextHuAt): ?array
    {
        if ($nextHuAt === null) {
            return null;
        }

        $today = now()->startOfDay();
        $dueDate = $nextHuAt->copy()->startOfDay();
        $daysUntil = (int) $today->diffInDays($dueDate, false);

        if ($daysUntil < 0) {
            $overdueDays = abs($daysUntil);
            $label = $overdueDays === 1
                ? 'HU überfällig seit 1 Tag'
                : "HU überfällig seit {$overdueDays} Tagen";
            $status = 'overdue';
        } elseif ($daysUntil === 0) {
            $label = 'HU fällig heute';
            $status = 'due_today';
        } elseif ($daysUntil <= 30) {
            $label = $daysUntil === 1
                ? 'HU fällig in 1 Tag'
                : "HU fällig in {$daysUntil} Tagen";
            $status = 'due_soon';
        } elseif ($daysUntil <= 62) {
            $months = max(1, (int) round($daysUntil / 30));
            $label = $months === 1
                ? 'HU fällig in ca. 1 Monat'
                : "HU fällig in ca. {$months} Monaten";
            $status = 'upcoming';
        } else {
            $months = max(2, (int) round($daysUntil / 30));
            $label = "HU fällig in ca. {$months} Monaten";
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
