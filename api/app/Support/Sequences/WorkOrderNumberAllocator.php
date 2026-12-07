<?php

namespace App\Support\Sequences;

use App\Models\Company;
use App\Models\TenantCounter;
use Illuminate\Support\Facades\DB;

final class WorkOrderNumberAllocator
{
    public function next(Company $company): string
    {
        $year = (int) now()->format('Y');
        $counterKey = "work_order_{$year}";
        $settings = is_array($company->settings) ? $company->settings : [];
        $prefix = is_string($settings['work_order_prefix'] ?? null)
            ? $settings['work_order_prefix']
            : 'A';

        $sequence = DB::transaction(function () use ($company, $counterKey): int {
            $counter = TenantCounter::query()
                ->where('company_id', $company->id)
                ->where('counter_key', $counterKey)
                ->lockForUpdate()
                ->first();

            if ($counter === null) {
                $counter = TenantCounter::query()->create([
                    'company_id' => $company->id,
                    'counter_key' => $counterKey,
                    'value' => 0,
                ]);

                $counter = TenantCounter::query()
                    ->whereKey($counter->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $next = $counter->value + 1;
            $counter->update(['value' => $next]);

            return $next;
        });

        return sprintf('%s-%d-%05d', $prefix, $year, $sequence);
    }
}
