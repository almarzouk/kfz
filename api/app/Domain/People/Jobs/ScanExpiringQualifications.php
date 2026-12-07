<?php

namespace App\Domain\People\Jobs;

use App\Domain\People\Events\QualificationExpiring;
use App\Models\Company;
use App\Models\EmployeeQualification;
use App\Models\User;
use App\Notifications\QualificationExpiringNotification;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\PermissionRegistrar;

final class ScanExpiringQualifications
{
    /** @var list<int> */
    private array $alertDays = [60, 14];

    public function run(?Carbon $asOf = null): int
    {
        $today = ($asOf ?? now())->startOfDay();
        $notified = 0;

        Company::query()->pluck('id')->each(function (string $companyId) use ($today, &$notified): void {
            $company = Company::query()->findOrFail($companyId);
            CurrentTenant::set($company->id, $company);
            CurrentTenant::applyDatabaseContext();

            /** @var PermissionRegistrar $registrar */
            $registrar = app(PermissionRegistrar::class);
            $registrar->setPermissionsTeamId($company->id);

            try {
                foreach ($this->alertDays as $days) {
                    $targetDate = $today->copy()->addDays($days)->toDateString();

                    $qualifications = EmployeeQualification::query()
                        ->with('employee')
                        ->whereDate('expires_at', $targetDate)
                        ->get();

                    foreach ($qualifications as $qualification) {
                        QualificationExpiring::dispatch($qualification, $days);

                        $recipients = User::query()
                            ->where('company_id', $companyId)
                            ->whereNull('disabled_at')
                            ->permission('employees.manage')
                            ->get();

                        if ($recipients->isNotEmpty()) {
                            Notification::send(
                                $recipients,
                                new QualificationExpiringNotification($qualification, $days),
                            );
                            $notified += $recipients->count();
                        }
                    }
                }
            } finally {
                CurrentTenant::clearDatabaseContext();
                CurrentTenant::forget();
            }
        });

        return $notified;
    }
}
