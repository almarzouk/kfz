<?php

use App\Domain\Billing\Actions\CreateBillingDocumentFromWorkOrder;
use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\Actions\UpdateBillingDocument;
use App\Domain\Billing\Events\InvoiceOverdue;
use App\Domain\Billing\Payments\MarkOverdueInvoices;
use App\Domain\Billing\Pdf\RenderBillingDocument;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Event;

function createFinalizedInvoice(Company $company, array $overrides = []): BillingDocument
{
    fakeGotenbergBillingPdf();

    $workOrder = createWorkOrderWithItems($company);

    return withTenant($company, function () use ($company, $workOrder, $overrides): BillingDocument {
        $document = app(CreateBillingDocumentFromWorkOrder::class)->execute(
            $company,
            $workOrder,
            BillingDocumentType::Invoice,
        );

        app(UpdateBillingDocument::class)->execute($company, $document, array_merge([
            'issue_date' => now()->toDateString(),
            'service_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
        ], $overrides));

        return app(FinalizeBillingDocument::class)->execute(
            $company,
            $document->fresh(['items', 'customer', 'vehicle']),
        );
    });
}

test('partial payments compute invoice status correctly', function (int $amount, string $expectedStatus) {
    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $invoice = createFinalizedInvoice($company);

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$invoice->id}/payments", [
            'method' => Payment::METHOD_UEBERWEISUNG,
            'amount_cents' => $amount,
            'paid_at' => now()->toDateString(),
        ])
        ->assertCreated();

    $invoice->refresh();

    expect($invoice->status->value)->toBe($expectedStatus);
})->with([
    'partial payment' => [10000, BillingDocumentStatus::PartiallyPaid->value],
    'full payment' => [23205, BillingDocumentStatus::Paid->value],
]);

test('overdue job is idempotent and emits event once', function () {
    Event::fake([InvoiceOverdue::class]);

    $company = Company::factory()->create();
    $invoice = createFinalizedInvoice($company, [
        'due_date' => now()->subDays(5)->toDateString(),
    ]);

    $markOverdue = app(MarkOverdueInvoices::class);

    expect($markOverdue->execute())->toBe(1)
        ->and($invoice->fresh()->status)->toBe(BillingDocumentStatus::Overdue);

    expect($markOverdue->execute())->toBe(0)
        ->and($invoice->fresh()->status)->toBe(BillingDocumentStatus::Overdue);

    Event::assertDispatched(InvoiceOverdue::class, 1);
});

test('receivables aging buckets reconcile with fixtures', function () {
    $company = Company::factory()->create();
    $user = createBillingActor($company);

    $current = createFinalizedInvoice($company, ['due_date' => now()->addDays(10)->toDateString()]);
    $overdue30 = createFinalizedInvoice($company, ['due_date' => now()->subDays(10)->toDateString()]);
    $overdue90 = createFinalizedInvoice($company, ['due_date' => now()->subDays(100)->toDateString()]);

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$overdue30->id}/payments", [
            'method' => Payment::METHOD_BAR,
            'amount_cents' => 5000,
            'paid_at' => now()->toDateString(),
        ])
        ->assertCreated();

    $report = $this->actingAs($user)
        ->getJson('/api/v1/receivables/aging')
        ->assertOk()
        ->json();

    expect($report['buckets']['current']['count'])->toBe(1)
        ->and($report['buckets']['current']['open_cents'])->toBe(23205)
        ->and($report['buckets']['days_1_30']['count'])->toBe(1)
        ->and($report['buckets']['days_90_plus']['count'])->toBe(1)
        ->and($report['total_open_cents'])->toBe(23205 + (23205 - 5000) + 23205);
});

test('mahnung pdf includes level fee', function () {
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $invoice = createFinalizedInvoice($company, [
        'due_date' => now()->subDays(20)->toDateString(),
    ]);

    $dunning = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$invoice->id}/dunning", [
            'level' => 2,
            'fee_cents' => 500,
        ])
        ->assertCreated()
        ->json('data');

    expect($dunning['type'])->toBe('dunning_notice')
        ->and($dunning['dunning_level'])->toBe(2)
        ->and($dunning['dunning_fee_cents'])->toBe(500);

    $document = BillingDocument::query()->with('items')->findOrFail($dunning['id']);
    $html = app(RenderBillingDocument::class)->renderHtml($document, $company);

    expect($html)->toContain('Mahnstufe')
        ->and($html)->toContain('Mahngebühr')
        ->and($html)->toContain('5,00');
});

test('payment recording requires payments.manage permission', function () {
    $company = Company::factory()->create();
    seedTenantRoles($company);
    $mechanic = User::factory()->create(['company_id' => $company->id]);
    assignTenantRole($mechanic, 'mechanic');

    $invoice = createFinalizedInvoice($company);

    $this->actingAs($mechanic)
        ->postJson("/api/v1/billing-documents/{$invoice->id}/payments", [
            'method' => Payment::METHOD_BAR,
            'amount_cents' => 1000,
            'paid_at' => now()->toDateString(),
        ])
        ->assertForbidden();
});
