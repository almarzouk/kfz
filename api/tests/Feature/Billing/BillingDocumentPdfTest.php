<?php

use App\Domain\Billing\Pdf\BillingMandatoryFieldsChecklist;
use App\Domain\Billing\Pdf\RenderBillingDocument;
use App\Mail\BillingDocumentMail;
use App\Models\BillingDocument;
use App\Models\Communication;
use App\Models\Company;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

test('rendered invoice html passes mandatory fields checklist', function () {
    $company = Company::factory()->create([
        'tax_number' => '123/456/78901',
        'vat_id' => 'DE123456789',
    ]);
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $documentId = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'invoice',
        ])
        ->json('data.id');

    $document = withTenant($company, fn () => BillingDocument::query()->with('items')->findOrFail($documentId));

    $html = app(RenderBillingDocument::class)->renderHtml($document, $company);
    $check = BillingMandatoryFieldsChecklist::verifyHtml($html);

    expect($check['passed'])->toBeTrue('Missing: '.implode(', ', $check['missing']))
        ->and($html)->toContain('Leistungsdatum')
        ->and($html)->toContain('Steuernummer')
        ->and($html)->toContain('Gesamtbetrag');
});

test('preview and finalized pdf use the same render template path', function () {
    fakeGotenbergBillingPdf('PREVIEW-AND-FINALIZE-SAME-TEMPLATE');

    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $documentId = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'invoice',
        ])
        ->json('data.id');

    $previewPdf = $this->actingAs($user)
        ->get("/api/v1/billing-documents/{$documentId}/preview.pdf")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->content();

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    $finalPdf = $this->actingAs($user)
        ->get("/api/v1/billing-documents/{$documentId}/pdf")
        ->assertOk()
        ->content();

    expect($previewPdf)->toContain('PREVIEW-AND-FINALIZE-SAME-TEMPLATE')
        ->and($finalPdf)->toContain('PREVIEW-AND-FINALIZE-SAME-TEMPLATE');
});

test('finalized invoice pdf passes mandatory fields checklist from pdf text', function () {
    Storage::fake('invoices_archive');
    $company = Company::factory()->create(['tax_number' => '123/456/78901']);
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $documentId = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", [
            'type' => 'invoice',
        ])
        ->json('data.id');

    $document = withTenant($company, fn () => BillingDocument::query()->with('items')->findOrFail($documentId));
    $html = app(RenderBillingDocument::class)->renderHtml($document, $company);

    fakeGotenbergBillingPdf($html);

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    $pdf = $this->actingAs($user)
        ->get("/api/v1/billing-documents/{$documentId}/pdf")
        ->assertOk()
        ->content();

    $check = BillingMandatoryFieldsChecklist::verifyPdf($pdf);

    expect($check['passed'])->toBeTrue('Missing: '.implode(', ', $check['missing']));
});

test('send billing document logs communication and stores archived pdf', function () {
    Mail::fake();
    Storage::fake('invoices_archive');
    fakeGotenbergBillingPdf('SEND-TEST-PDF');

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

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/send")
        ->assertOk()
        ->assertJsonPath('data.status', 'sent');

    $communication = Communication::query()->where('related_type', 'billing_document')
        ->where('related_id', $documentId)
        ->first();

    expect($communication)->not->toBeNull()
        ->and($communication?->channel)->toBe('email')
        ->and($communication?->status)->toBe('sent');

    Mail::assertSent(BillingDocumentMail::class);
});

test('signed download route serves archived pdf without session auth', function () {
    Storage::fake('invoices_archive');
    fakeGotenbergBillingPdf('SIGNED-DOWNLOAD-PDF');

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

    $url = URL::temporarySignedRoute(
        'billing-documents.download',
        now()->addHour(),
        ['billingDocument' => $documentId],
    );

    $this->get($url)
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});
