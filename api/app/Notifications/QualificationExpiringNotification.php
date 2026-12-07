<?php

namespace App\Notifications;

use App\Models\EmployeeQualification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class QualificationExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly EmployeeQualification $qualification,
        public readonly int $daysUntilExpiry,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $employee = $this->qualification->employee;

        return [
            'type' => 'qualification_expiring',
            'employee_id' => $employee?->id,
            'employee_name' => $employee?->displayName(),
            'qualification_id' => $this->qualification->id,
            'qualification_label' => $this->qualification->label,
            'expires_at' => $this->qualification->expires_at?->toDateString(),
            'days_until_expiry' => $this->daysUntilExpiry,
            'message' => sprintf(
                '%s läuft in %d Tagen ab (%s).',
                $this->qualification->label,
                $this->daysUntilExpiry,
                $this->qualification->expires_at?->format('d.m.Y') ?? '—',
            ),
        ];
    }
}
