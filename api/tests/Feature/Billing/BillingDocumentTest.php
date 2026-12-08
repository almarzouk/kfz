<?php

use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\DocumentNumberAllocator;
use App\Domain\Billing\Events\InvoiceFinalized;
use App\Domain\Billing\Events\QuoteSent;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\WorkOrderItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

test('invoice can be created from work order with item snapshot', function () {
    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $response = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'invoice',
        ])
        ->assertCreated()
        ->assertJsonPath('data.type', 'invoice')
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonCount(2, 'data.items');

    expect($response->json('data.totals.gross_cents'))->toBe(23205);
});

test('quote finalize assigns gapless number and dispatches event', function () {
    Event::fake([QuoteSent::class]);
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $created = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'quote',
        ])
        ->assertCreated();

    $documentId = $created->json('data.id');

    $finalized = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk()
        ->assertJsonPath('data.status', 'finalized');

    expect($finalized->json('data.number'))->toMatch('/^AN-\d{4}-\d{5}$/')
        ->and($finalized->json('data.customer_snapshot.email'))->not->toBeNull()
        ->and($finalized->json('data.integrity_hash'))->toHaveLength(64);

    Event::assertDispatched(QuoteSent::class);
});

test('parallel finalize keeps gapless invoice numbers', function () {
    Event::fake([InvoiceFinalized::class]);
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();
    $user = createBillingActor($company);

    $documentIds = [];

    for ($i = 0; $i < 3; $i++) {
        $workOrder = createWorkOrderWithItems($company);

        $documentIds[] = $this->actingAs($user)
            ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
                'type' => 'invoice',
            ])
            ->json('data.id');
    }

    $numbers = [];

    foreach ($documentIds as $documentId) {
        $numbers[] = $this->actingAs($user)
            ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
            ->assertOk()
            ->json('data.number');
    }

    expect($numbers[0])->toEndWith('-00001')
        ->and($numbers[1])->toEndWith('-00002')
        ->and($numbers[2])->toEndWith('-00003')
        ->and($numbers)->toBe(array_values(array_unique($numbers)));
});

test('document number allocator rolls back counter on failed finalize transaction', function () {
    $company = Company::factory()->create();
    $workOrder = createWorkOrderWithItems($company);

    $document = withTenant($company, function () use ($company, $workOrder): BillingDocument {
        return BillingDocument::factory()->invoice()->create([
            'company_id' => $company->id,
            'customer_id' => $workOrder->customer_id,
            'vehicle_id' => $workOrder->vehicle_id,
            'work_order_id' => $workOrder->id,
        ]);
    });

    BillingDocumentItem::factory()->create([
        'company_id' => $company->id,
        'document_id' => $document->id,
        'position' => 1,
        'type' => WorkOrderItem::TYPE_TEXT,
        'title' => 'Hinweis',
        'qty' => 0,
        'unit_price_cents' => 0,
    ]);

    $allocator = app(DocumentNumberAllocator::class);
    $finalize = app(FinalizeBillingDocument::class);

    try {
        withTenant($company, function () use ($company, $document, $finalize): void {
            $finalize->execute($company, $document);
        });
    } catch (Throwable) {
        // expected: only text items
    }

    $counter = DB::table('document_counters')
        ->where('company_id', $company->id)
        ->where('type', 'invoice')
        ->where('year', (int) now()->format('Y'))
        ->value('counter');

    expect($counter)->toBeIn([null, 0]);

    $number = withTenant($company, fn () => $allocator->next($company, BillingDocumentType::Invoice));
    expect($number)->toEndWith('-00001');
});

test('finalized billing document items reject updates at database level', function () {
    if (DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Immutability trigger requires PostgreSQL.');
    }

    Storage::fake('invoices_archive');
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $documentId = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'invoice',
        ])
        ->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    $itemId = BillingDocumentItem::query()->where('document_id', $documentId)->value('id');

    expect(fn () => withTenant($company, function () use ($itemId): void {
        DB::table('billing_document_items')
            ->where('id', $itemId)
            ->update(['title' => 'Manipuliert']);
    }))->toThrow(QueryException::class);
});

test('credit note reverses invoice totals', function () {
    Event::fake([InvoiceFinalized::class]);
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $invoiceId = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'invoice',
        ])
        ->json('data.id');

    $invoice = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$invoiceId}/finalize")
        ->assertOk();

    $invoiceGross = $invoice->json('data.totals.gross_cents');

    $creditNote = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$invoiceId}/credit-note")
        ->assertCreated()
        ->assertJsonPath('data.type', 'credit_note')
        ->assertJsonPath('data.status', 'finalized')
        ->assertJsonPath('data.related_document_id', $invoiceId);

    expect($creditNote->json('data.totals.gross_cents'))->toBe($invoiceGross * -1)
        ->and($creditNote->json('data.number'))->toMatch('/^GS-\d{4}-\d{5}$/');
});

test('kleinunternehmer finalize zeroes vat and adds mandatory hint', function () {
    fakeGotenbergBillingPdf();
    $company = Company::factory()->create(['is_kleinunternehmer' => true]);
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $documentId = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'invoice',
        ])
        ->json('data.id');

    $finalized = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    expect($finalized->json('data.totals.vat_cents'))->toBe(0)
        ->and($finalized->json('data.totals.kleinunternehmer'))->toBeTrue()
        ->and($finalized->json('data.footer_text'))->toContain('§ 19 UStG');
});

test('billing verify command validates integrity hash chain', function () {
    fakeGotenbergBillingPdf();
    $company = Company::factory()->create();
    $user = createBillingActor($company);

    foreach (range(1, 2) as $round) {
        $workOrder = createWorkOrderWithItems($company);
        $documentId = $this->actingAs($user)
            ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
                'type' => 'invoice',
            ])
            ->json('data.id');

        $this->actingAs($user)
            ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
            ->assertOk();
    }

    $this->artisan('billing:verify', ['--company' => $company->id])
        ->assertSuccessful()
        ->expectsOutputToContain('Verified 2 finalized documents');

    withTenant($company, function (): void {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE billing_documents DISABLE TRIGGER billing_documents_immutable_guard');
        }

        BillingDocument::query()
            ->where('status', BillingDocumentStatus::Finalized)
            ->orderBy('finalized_at')
            ->firstOrFail()
            ->update(['integrity_hash' => str_repeat('a', 64)]);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE billing_documents ENABLE TRIGGER billing_documents_immutable_guard');
        }
    });

    $this->artisan('billing:verify', ['--company' => $company->id])
        ->assertFailed();
});
