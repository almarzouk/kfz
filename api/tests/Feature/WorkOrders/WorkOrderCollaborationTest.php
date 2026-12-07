<?php

use App\Domain\WorkOrders\Qc\ApplyQcChecklistTemplate;
use App\Domain\WorkOrders\States\WorkOrderStatus;
use App\Http\Resources\WorkOrders\WorkOrderMediaPortalResource;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use App\Models\WorkOrderTask;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function createCollaborationActor(Company $company, string $role = 'owner'): User
{
    seedTenantRoles($company);
    $user = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($user, $role);

    return $user;
}

test('qc template instantiates tasks when entering qualitaetskontrolle', function () {
    $company = Company::factory()->create();
    $user = createCollaborationActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $workOrder = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        return WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => WorkOrderStatus::InArbeit->value,
        ]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/transition-status", [
            'status' => WorkOrderStatus::Qualitaetskontrolle->value,
        ])
        ->assertOk();

    $tasks = withTenant($company, fn () => WorkOrderTask::query()
        ->where('work_order_id', $workOrder->id)
        ->where('source', WorkOrderTask::SOURCE_QC_TEMPLATE)
        ->get());

    expect($tasks)->toHaveCount(5)
        ->and($tasks->pluck('title')->all())->toContain('Probefahrt durchgeführt');
});

test('qc template is idempotent when already applied', function () {
    $company = Company::factory()->create();
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $workOrder = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        return WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => WorkOrderStatus::Qualitaetskontrolle->value,
        ]);
    });

    $applyTemplate = app(ApplyQcChecklistTemplate::class);

    withTenant($company, fn () => $applyTemplate->execute($workOrder));
    withTenant($company, fn () => $applyTemplate->execute($workOrder->fresh()));

    $count = withTenant($company, fn () => WorkOrderTask::query()
        ->where('work_order_id', $workOrder->id)
        ->where('source', WorkOrderTask::SOURCE_QC_TEMPLATE)
        ->count());

    expect($count)->toBe(5);
});

test('work order task checklist supports create toggle and delete', function () {
    $company = Company::factory()->create();
    $user = createCollaborationActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $workOrder = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        return WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
    });

    $createResponse = $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/tasks", [
            'title' => 'Ölstand prüfen',
        ])
        ->assertCreated()
        ->assertJsonPath('data.title', 'Ölstand prüfen')
        ->assertJsonPath('data.is_done', false);

    $taskId = $createResponse->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/tasks/{$taskId}/toggle-done")
        ->assertOk()
        ->assertJsonPath('data.is_done', true);

    $this->actingAs($user)
        ->deleteJson("/api/v1/work-orders/{$workOrder->id}/tasks/{$taskId}")
        ->assertNoContent();
});

test('work order media upload stores file and supports share flag', function () {
    Storage::fake('documents');

    $company = Company::factory()->create();
    $user = createCollaborationActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $workOrder = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        return WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
    });

    $file = UploadedFile::fake()->image('finding.jpg', 800, 600);

    $this->actingAs($user)
        ->post("/api/v1/work-orders/{$workOrder->id}/media", [
            'file' => $file,
            'kind' => WorkOrderMedia::KIND_FINDING,
            'caption' => 'Rost an Trägerblech',
            'share_with_customer' => true,
        ])
        ->assertCreated()
        ->assertJsonPath('data.kind', WorkOrderMedia::KIND_FINDING)
        ->assertJsonPath('data.share_with_customer', true);

    $media = withTenant($company, fn () => WorkOrderMedia::query()->where('work_order_id', $workOrder->id)->first());

    expect($media)->not->toBeNull();
    Storage::disk('documents')->assertExists($media->path);
});

test('portal media serializer only exposes share flagged media', function () {
    $company = Company::factory()->create();
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    withTenant($company, function () use ($company, $customer, $vehicle): void {
        $workOrder = WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);

        WorkOrderMedia::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'share_with_customer' => true,
            'caption' => 'Sichtbar',
        ]);
        WorkOrderMedia::factory()->create([
            'company_id' => $company->id,
            'work_order_id' => $workOrder->id,
            'share_with_customer' => false,
            'caption' => 'Intern',
        ]);

        $shareable = WorkOrderMedia::query()
            ->where('work_order_id', $workOrder->id)
            ->shareable()
            ->get();

        $payload = WorkOrderMediaPortalResource::collection($shareable)->resolve();

        expect($payload)->toHaveCount(1)
            ->and($payload[0]['caption'])->toBe('Sichtbar')
            ->and(collect($payload)->pluck('caption')->all())->not->toContain('Intern');
    });
});

test('work order comments append internal thread entries', function () {
    $company = Company::factory()->create();
    $user = createCollaborationActor($company);
    $customer = Customer::factory()->create(['company_id' => $company->id]);
    $vehicle = Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]);

    $workOrder = withTenant($company, function () use ($company, $customer, $vehicle): WorkOrder {
        return WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
        ]);
    });

    $this->actingAs($user)
        ->postJson("/api/v1/work-orders/{$workOrder->id}/comments", [
            'body' => 'Kunde wünscht Rückruf vor Zusatzarbeiten.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Kunde wünscht Rückruf vor Zusatzarbeiten.');

    $this->actingAs($user)
        ->getJson("/api/v1/work-orders/{$workOrder->id}/comments")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});
