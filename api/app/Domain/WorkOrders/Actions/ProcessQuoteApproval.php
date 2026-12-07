<?php

namespace App\Domain\WorkOrders\Actions;

use App\Domain\WorkOrders\Events\QuoteItemDeclined;
use App\Domain\WorkOrders\Events\WorkOrderStatusChanged;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\ApprovalToken;
use App\Models\QuoteDecisionSnapshot;
use App\Models\WorkOrderComment;
use App\Models\WorkOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProcessQuoteApproval
{
    /**
     * @param  list<string>  $approvedItemIds
     * @param  list<string>  $declinedItemIds
     * @param  array<string, string|null>  $itemComments
     * @return array{work_order_id: string, status: string, snapshot_hash: string}
     */
    public function execute(
        ApprovalToken $token,
        array $approvedItemIds,
        array $declinedItemIds,
        array $itemComments = [],
    ): array {
        if (! $token->isValid()) {
            throw ValidationException::withMessages([
                'token' => ['Der Freigabe-Link ist abgelaufen oder wurde bereits verwendet.'],
            ]);
        }

        $workOrder = $token->workOrder()->with('items')->firstOrFail();

        return DB::transaction(function () use ($token, $workOrder, $approvedItemIds, $declinedItemIds, $itemComments): array {
            $now = now();
            $decisions = [];

            foreach ($workOrder->items as $item) {
                if ($item->approval_status !== WorkOrderItem::APPROVAL_PENDING) {
                    continue;
                }

                $comment = $itemComments[$item->id] ?? null;

                if (in_array($item->id, $approvedItemIds, true)) {
                    $item->update([
                        'approval_status' => WorkOrderItem::APPROVAL_APPROVED,
                        'approved_at' => $now,
                        'approval_meta' => array_filter([
                            'comment' => $comment,
                            'decided_at' => $now->toIso8601String(),
                        ]),
                    ]);
                    $decisions[] = [
                        'item_id' => $item->id,
                        'decision' => 'approved',
                        'comment' => $comment,
                    ];
                } elseif (in_array($item->id, $declinedItemIds, true)) {
                    $item->update([
                        'approval_status' => WorkOrderItem::APPROVAL_DECLINED,
                        'approved_at' => $now,
                        'approval_meta' => array_filter([
                            'comment' => $comment,
                            'decided_at' => $now->toIso8601String(),
                        ]),
                    ]);
                    $decisions[] = [
                        'item_id' => $item->id,
                        'decision' => 'declined',
                        'comment' => $comment,
                    ];
                    QuoteItemDeclined::dispatch($item->fresh() ?? $item, $comment);
                }
            }

            $workOrder->refresh('items');

            $hasPending = $workOrder->items->contains(
                fn (WorkOrderItem $item): bool => $item->approval_status === WorkOrderItem::APPROVAL_PENDING,
            );

            $previousStatus = WorkOrderStatus::tryFrom($workOrder->status);

            if (! $hasPending) {
                $hasApproved = $workOrder->items->contains(
                    fn (WorkOrderItem $item): bool => $item->approval_status === WorkOrderItem::APPROVAL_APPROVED,
                );

                $nextStatus = $hasApproved
                    ? WorkOrderStatus::FreigabeErhalten
                    : WorkOrderStatus::Abgelehnt;

                $workOrder->update(['status' => $nextStatus->value]);
                $token->update(['consumed_at' => $now]);

                if ($previousStatus !== null && $previousStatus !== $nextStatus) {
                    WorkOrderStatusChanged::dispatch($workOrder->fresh() ?? $workOrder, $previousStatus, $nextStatus);
                }

                $declinedTitles = $workOrder->items
                    ->filter(fn (WorkOrderItem $item): bool => $item->approval_status === WorkOrderItem::APPROVAL_DECLINED)
                    ->map(fn (WorkOrderItem $item): string => $item->title)
                    ->values()
                    ->all();

                if ($declinedTitles !== []) {
                    WorkOrderComment::query()->create([
                        'work_order_id' => $workOrder->id,
                        'body' => 'Kunde hat abgelehnt: '.implode(', ', $declinedTitles),
                        'author_id' => null,
                        'created_at' => $now,
                    ]);
                }
            }

            $snapshotPayload = [
                'work_order_id' => $workOrder->id,
                'decisions' => $decisions,
                'decided_at' => $now->toIso8601String(),
            ];
            $contentHash = hash('sha256', json_encode($snapshotPayload, JSON_THROW_ON_ERROR));

            QuoteDecisionSnapshot::query()->create([
                'company_id' => $workOrder->company_id,
                'work_order_id' => $workOrder->id,
                'approval_token_id' => $token->id,
                'payload' => $snapshotPayload,
                'content_hash' => $contentHash,
                'created_at' => $now,
            ]);

            return [
                'work_order_id' => $workOrder->id,
                'status' => $workOrder->fresh()->status,
                'snapshot_hash' => $contentHash,
            ];
        });
    }
}
