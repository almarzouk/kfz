<?php

namespace App\Domain\Platform\Billing;

use App\Domain\Analytics\UsageMetricRecorder;
use App\Domain\Platform\Features\PlanFeatureMatrix;
use App\Exceptions\UsageLimitExceededException;
use App\Models\Company;
use App\Models\UsageMetric;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

final class UsageLimitService
{
    public function __construct(private readonly UsageMetricRecorder $recorder) {}

    /** @return array<string, int|null> */
    public function limitsFor(Company $company): array
    {
        $company->loadMissing('plan');
        $planLimits = is_array($company->plan?->limits)
            ? $company->plan->limits
            : PlanFeatureMatrix::limitsByPlanKey()['starter'];

        $override = is_array($company->limits_override) ? $company->limits_override : [];

        return array_merge($planLimits, $override);
    }

    public function activeUserCount(Company $company): int
    {
        return User::withoutCompanyScope()
            ->where('company_id', $company->id)
            ->count();
    }

    public function automationSendsThisMonth(Company $company): int
    {
        return (int) UsageMetric::query()
            ->where('company_id', $company->id)
            ->where('metric', 'automation_sends')
            ->whereBetween('day', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->sum('value');
    }

    public function usageFor(Company $company, string $metric): int
    {
        return match ($metric) {
            'users' => $this->activeUserCount($company),
            'automation_sends' => $this->automationSendsThisMonth($company),
            default => 0,
        };
    }

    /** @return 'ok'|'warn'|'blocked' */
    public function statusFor(Company $company, string $metric): string
    {
        $limits = $this->limitsFor($company);
        $limit = $limits[$metric] ?? null;

        if (! is_int($limit) || $limit <= 0) {
            return 'ok';
        }

        $usage = $this->usageFor($company, $metric);

        if ($usage >= $limit) {
            return 'blocked';
        }

        if (($usage / $limit) >= 0.8) {
            return 'warn';
        }

        return 'ok';
    }

    /** @return array<string, array{usage: int, limit: int|null, status: string, percent: int|null}> */
    public function snapshot(Company $company): array
    {
        $limits = $this->limitsFor($company);
        $snapshot = [];

        foreach (['users', 'automation_sends'] as $metric) {
            $limit = isset($limits[$metric]) && is_int($limits[$metric]) ? $limits[$metric] : null;
            $usage = $this->usageFor($company, $metric);
            $status = $this->statusFor($company, $metric);
            $percent = $limit !== null && $limit > 0
                ? min(100, (int) round(($usage / $limit) * 100))
                : null;

            $snapshot[$metric] = [
                'usage' => $usage,
                'limit' => $limit,
                'status' => $status,
                'percent' => $percent,
            ];
        }

        return $snapshot;
    }

    public function allowsAutomationSend(Company $company): bool
    {
        if ($this->isAutomationPaused($company)) {
            return false;
        }

        return $this->statusFor($company, 'automation_sends') !== 'blocked';
    }

    public function assertCanInviteUser(Company $company): void
    {
        if ($this->statusFor($company, 'users') === 'blocked') {
            $limits = $this->limitsFor($company);
            $limit = (int) ($limits['users'] ?? 0);

            throw new UsageLimitExceededException(
                metric: 'users',
                limit: $limit,
                usage: $this->activeUserCount($company),
                message: 'Das Benutzerlimit Ihres Plans ist erreicht.',
            );
        }
    }

    public function recordAutomationSend(Company $company): void
    {
        $this->recorder->increment($company, 'automation_sends');

        if ($this->statusFor($company, 'automation_sends') === 'blocked') {
            $this->pauseAutomation($company);
            $this->notifyOwnerCapReached($company, 'automation_sends');
        } elseif ($this->statusFor($company, 'automation_sends') === 'warn') {
            $this->notifyOwnerCapWarning($company, 'automation_sends');
        }
    }

    public function isAutomationPaused(Company $company): bool
    {
        $settings = is_array($company->settings) ? $company->settings : [];

        return ! empty($settings['automation_paused_at']);
    }

    public function pauseAutomation(Company $company): void
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        $settings['automation_paused_at'] = now()->toIso8601String();
        $company->forceFill(['settings' => $settings])->save();
    }

    public function resumeAutomation(Company $company): void
    {
        $settings = is_array($company->settings) ? $company->settings : [];
        unset($settings['automation_paused_at']);
        $company->forceFill(['settings' => $settings])->save();
    }

    private function notifyOwnerCapReached(Company $company, string $metric): void
    {
        Cache::put($this->notificationKey($company, $metric, 'blocked'), true, now()->addDay());
    }

    private function notifyOwnerCapWarning(Company $company, string $metric): void
    {
        Cache::put($this->notificationKey($company, $metric, 'warn'), true, now()->addDay());
    }

    /** @return array<string, bool> */
    public function pendingNotifications(Company $company): array
    {
        return [
            'automation_sends_warn' => Cache::get($this->notificationKey($company, 'automation_sends', 'warn'), false) === true,
            'automation_sends_blocked' => Cache::get($this->notificationKey($company, 'automation_sends', 'blocked'), false) === true,
            'users_warn' => Cache::get($this->notificationKey($company, 'users', 'warn'), false) === true,
            'users_blocked' => Cache::get($this->notificationKey($company, 'users', 'blocked'), false) === true,
        ];
    }

    private function notificationKey(Company $company, string $metric, string $level): string
    {
        return 'usage_cap:'.$company->id.':'.$metric.':'.$level;
    }
}
