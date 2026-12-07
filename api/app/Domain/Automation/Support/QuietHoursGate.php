<?php

namespace App\Domain\Automation\Support;

use App\Models\Company;
use Illuminate\Support\Carbon;

final class QuietHoursGate
{
    /**
     * @param  array<string, mixed>|null  $channelPolicy
     */
    public function adjustForSend(Carbon $at, ?Company $company = null, ?array $channelPolicy = null): Carbon
    {
        $settings = $this->resolveQuietHours($company, $channelPolicy);

        if (! ($settings['enabled'] ?? true)) {
            return $at->copy();
        }

        $start = (string) ($settings['start'] ?? '20:00');
        $end = (string) ($settings['end'] ?? '08:00');

        $candidate = $at->copy();

        for ($i = 0; $i < 3; $i++) {
            if (! $this->isQuiet($candidate, $start, $end)) {
                return $candidate;
            }

            [$endHour, $endMinute] = array_map('intval', explode(':', $end));
            $candidate = $candidate->copy()->startOfDay()->addDays(
                $candidate->format('H:i') >= $start ? 1 : 0,
            )->setTime($endHour, $endMinute);
        }

        return $candidate;
    }

    public function isDispatchAllowed(Carbon $now, ?Company $company = null, ?array $channelPolicy = null): bool
    {
        $settings = $this->resolveQuietHours($company, $channelPolicy);

        if (! ($settings['enabled'] ?? true)) {
            return true;
        }

        return ! $this->isQuiet($now, (string) ($settings['start'] ?? '20:00'), (string) ($settings['end'] ?? '08:00'));
    }

    /**
     * @param  array<string, mixed>|null  $channelPolicy
     * @return array{enabled?: bool, start?: string, end?: string}
     */
    private function resolveQuietHours(?Company $company, ?array $channelPolicy): array
    {
        if (is_array($channelPolicy['quiet_hours'] ?? null)) {
            return $channelPolicy['quiet_hours'];
        }

        $settings = is_array($company?->settings) ? $company->settings : [];
        $quiet = $settings['quiet_hours'] ?? [];

        return is_array($quiet) ? $quiet : [];
    }

    private function isQuiet(Carbon $at, string $start, string $end): bool
    {
        $time = $at->format('H:i');

        if ($start <= $end) {
            return $time >= $start && $time < $end;
        }

        return $time >= $start || $time < $end;
    }
}
