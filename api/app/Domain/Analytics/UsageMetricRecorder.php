<?php

namespace App\Domain\Analytics;

use App\Models\Company;
use App\Models\UsageMetric;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

final class UsageMetricRecorder
{
    public function increment(Company $company, string $metric, int $amount = 1, ?Carbon $day = null): UsageMetric
    {
        $day ??= now()->startOfDay();

        $existing = UsageMetric::query()
            ->where('company_id', $company->id)
            ->where('day', $day->toDateString())
            ->where('metric', $metric)
            ->first();

        if ($existing instanceof UsageMetric) {
            $existing->value = max(0, $existing->value + $amount);
            $existing->save();

            return $existing;
        }

        try {
            return UsageMetric::query()->create([
                'company_id' => $company->id,
                'day' => $day->toDateString(),
                'metric' => $metric,
                'value' => $amount,
            ]);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? '') !== '23505') {
                throw $exception;
            }

            $existing = UsageMetric::query()
                ->where('company_id', $company->id)
                ->where('day', $day->toDateString())
                ->where('metric', $metric)
                ->firstOrFail();

            $existing->value = max(0, $existing->value + $amount);
            $existing->save();

            return $existing;
        }
    }
}
