<?php

namespace App\Domain\WorkOrders\Actions;

use App\Models\ApprovalToken;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Support\Str;

final class IssueQuoteApprovalLink
{
    /**
     * @return array{token: string, url: string, expires_at: string}
     */
    public function execute(WorkOrder $workOrder, ?User $issuer = null, int $ttlDays = 14): array
    {
        $plainToken = Str::random(48);

        ApprovalToken::query()
            ->where('work_order_id', $workOrder->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $record = ApprovalToken::query()->create([
            'company_id' => $workOrder->company_id,
            'work_order_id' => $workOrder->id,
            'token' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays($ttlDays),
            'created_by' => $issuer?->id,
        ]);

        $frontend = rtrim((string) config('app.frontend_url', config('app.url', 'http://localhost:3000')), '/');
        $url = $frontend.'/portal/freigabe/'.$plainToken;

        return [
            'token' => $plainToken,
            'url' => $url,
            'expires_at' => $record->expires_at->toIso8601String(),
        ];
    }
}
