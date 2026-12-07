<?php

use App\Domain\WorkOrders\Actions\IssueQuoteApprovalLink;
use App\Domain\WorkOrders\Events\QuoteItemDeclined;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Models\Company;
use App\Models\QuoteDecisionSnapshot;
use App\Models\WorkOrder;
use App\Models\WorkOrderComment;
use App\Models\WorkOrderItem;
use App\Models\WorkOrderMedia;
use Illuminate\Support\Facades\Event;

test('customer can decline items with comments and snapshot hash is stored', function () {
    Event::fake([QuoteItemDeclined::class]);

    $company = Company::factory()->create();

    $workOrder = withTenant($company, function () use ($company): WorkOrder {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'status' => WorkOrderStatus::KvaVersendet->value,
        ]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 1,
            'title' => 'Bremsbeläge',
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'position' => 2,
            'title' => 'Unnötige Arbeit',
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);

        return $workOrder;
    });

    $link = withTenant($company, fn () => app(IssueQuoteApprovalLink::class)->execute($workOrder));
    $preview = $this->getJson('/api/v1/public/quote-approvals/'.$link['token'])->assertOk();
    $items = collect($preview->json('data.items'));

    $declineId = $items->last()['id'];
    $approveId = $items->first()['id'];

    $this->postJson('/api/v1/public/quote-approvals/'.$link['token'], [
        'approved_item_ids' => [$approveId],
        'declined_item_ids' => [$declineId],
        'item_comments' => [
            $declineId => 'Zu teuer, bitte Alternative',
        ],
    ])->assertOk()
        ->assertJsonPath('data.status', WorkOrderStatus::FreigabeErhalten->value)
        ->assertJsonStructure(['data' => ['snapshot_hash']]);

    Event::assertDispatched(QuoteItemDeclined::class);

    withTenant($company, function () use ($workOrder): void {
        expect(QuoteDecisionSnapshot::query()->where('work_order_id', $workOrder->id)->exists())->toBeTrue()
            ->and(WorkOrderComment::query()->where('work_order_id', $workOrder->id)->exists())->toBeTrue();
    });
});

test('quote approval preview includes shared photos and branding', function () {
    $company = Company::factory()->create([
        'settings' => [
            'portal_branding' => [
                'primary_color' => '#ff0000',
                'secondary_color' => '#00ff00',
            ],
        ],
    ]);

    $workOrder = withTenant($company, function () use ($company): WorkOrder {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'status' => WorkOrderStatus::KvaVersendet->value,
        ]);

        WorkOrderItem::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'approval_status' => WorkOrderItem::APPROVAL_PENDING,
        ]);

        WorkOrderMedia::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'share_with_customer' => true,
            'caption' => 'Schaden vorne',
        ]);

        return $workOrder;
    });

    $link = withTenant($company, fn () => app(IssueQuoteApprovalLink::class)->execute($workOrder));

    $this->getJson('/api/v1/public/quote-approvals/'.$link['token'])
        ->assertOk()
        ->assertJsonPath('data.branding.primary_color', '#ff0000')
        ->assertJsonCount(1, 'data.photos');
});
