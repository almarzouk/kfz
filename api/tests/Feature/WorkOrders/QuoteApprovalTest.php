<?php

use App\Domain\WorkOrders\Actions\IssueQuoteApprovalLink;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\ApprovalToken;
use App\Models\Company;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;

test('customer can approve pending items via public token link', function () {
    $company = Company::factory()->create();
    $user = withTenant($company, fn () => createBillingActor($company));

    $workOrder = withTenant($company, function () use ($company): WorkOrder {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'status' => WorkOrderStatus::KvaVersendet->value,
        ]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 1,
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 2,
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);

        return $workOrder;
    });

    $link = withTenant($company, fn () => app(IssueQuoteApprovalLink::class)->execute($workOrder, $user));

    $preview = $this->getJson('/api/v1/public/quote-approvals/'.$link['token'])
        ->assertOk()
        ->assertJsonPath('data.work_order.number', $workOrder->number);

    $itemIds = collect($preview->json('data.items'))->pluck('id')->all();

    $this->postJson('/api/v1/public/quote-approvals/'.$link['token'], [
        'approved_item_ids' => $itemIds,
        'declined_item_ids' => [],
    ])->assertOk()
        ->assertJsonPath('data.status', WorkOrderStatus::FreigabeErhalten->value);

    withTenant($company, function () use ($workOrder): void {
        expect($workOrder->fresh()->status)->toBe(WorkOrderStatus::FreigabeErhalten->value)
            ->and(
                WorkOrderItem::query()
                    ->where('work_order_id', $workOrder->id)
                    ->where('approval_status', WorkOrderItem::APPROVAL_PENDING)
                    ->count(),
            )->toBe(0);
    });
});

test('expired approval token returns 404', function () {
    $company = Company::factory()->create();
    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'company_id' => $company->id,
        'status' => WorkOrderStatus::KvaVersendet->value,
    ]));

    $link = withTenant($company, fn () => app(IssueQuoteApprovalLink::class)->execute($workOrder));

    $tokenRecord = ApprovalToken::query()
        ->withoutGlobalScopes()
        ->where('work_order_id', $workOrder->id)
        ->firstOrFail();

    $tokenRecord->update(['expires_at' => now()->subDay()]);

    $this->getJson('/api/v1/public/quote-approvals/'.$link['token'])
        ->assertNotFound();
});
