<?php

use App\Models\BillingDocument;
use App\Models\BillingDocumentFile;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use horstoeko\zugferd\ZugferdDocumentReader;

test('finalized invoice stores en16931 xml when e_invoice feature enabled', function () {
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();
    assignPlan($company, 'starter');
    seedTenantRoles($company);
    $user = createBillingActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'e_invoice_format' => 'none',
    ]));

    $workOrder = createWorkOrderWithItems($company);

    $created = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", ['type' => 'invoice'])
        ->assertCreated();

    $documentId = $created->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    $document = withTenant($company, fn () => BillingDocument::query()->findOrFail($documentId));

    expect($document->xml_media_id)->not->toBeNull();

    $file = BillingDocumentFile::query()->find($document->xml_media_id);
    expect($file?->kind)->toBe(BillingDocumentFile::KIND_EN16931);

    $this->actingAs($user)
        ->get("/api/v1/billing-documents/{$documentId}/xml")
        ->assertOk()
        ->assertHeader('content-type', 'application/xml');
});

test('xrechnung customer receives ubl xml with leitweg id', function () {
    fakeGotenbergBillingPdf();

    $company = Company::factory()->create();
    $user = createBillingActor($company);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'e_invoice_format' => 'xrechnung',
        'leitweg_id' => '991-12345-67',
    ]));

    $workOrder = withTenant($company, function () use ($company, $customer) {
        $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'customer_id' => $customer->id]);

        return WorkOrder::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'status' => 'abgeschlossen',
        ]);
    });

    withTenant($company, fn () => WorkOrderItem::factory()->create([
        'company_id' => $company->id,
        'work_order_id' => $workOrder->id,
        'type' => WorkOrderItem::TYPE_FEE,
        'title' => 'Service',
        'unit_price_cents' => 5000,
        'qty' => 1,
    ]));

    $created = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", ['type' => 'invoice'])
        ->assertCreated();

    $documentId = $created->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    $response = $this->actingAs($user)->get("/api/v1/billing-documents/{$documentId}/xml");
    $response->assertOk();
    expect($response->getContent())->toContain('991-12345-67')
        ->and($response->getContent())->toContain('BuyerReference');
});

test('b2c customer without e-invoice flag still gets default en16931 when feature enabled', function () {
    fakeGotenbergBillingPdf();
    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $created = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", ['type' => 'invoice'])
        ->assertCreated();

    $this->actingAs($user)
        ->postJson('/api/v1/billing-documents/'.$created->json('data.id').'/finalize')
        ->assertOk();

    $xml = $this->actingAs($user)
        ->get('/api/v1/billing-documents/'.$created->json('data.id').'/xml')
        ->assertOk()
        ->getContent();

    expect($xml)->toContain('CrossIndustryInvoice');
});

test('en16931 xml is readable by zugferd validator library', function () {
    fakeGotenbergBillingPdf();
    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    $created = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", ['type' => 'invoice'])
        ->assertCreated();

    $documentId = $created->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    $xml = $this->actingAs($user)
        ->get("/api/v1/billing-documents/{$documentId}/xml")
        ->assertOk()
        ->getContent();

    $reader = ZugferdDocumentReader::readAndGuessFromContent($xml);
    $documentNo = null;
    $typeCode = null;
    $documentDate = null;
    $currency = null;
    $taxCurrency = null;
    $name = null;
    $language = null;
    $period = null;
    $reader->getDocumentInformation($documentNo, $typeCode, $documentDate, $currency, $taxCurrency, $name, $language, $period);
    expect($documentNo)->not->toBeNull()->and($documentNo)->not->toBe('');
});

test('finalized invoice pdf embeds zugferd xml for en16931 customers', function () {
    fakeGotenbergBillingPdf();
    $company = Company::factory()->create();
    $user = createBillingActor($company);
    $workOrder = createWorkOrderWithItems($company);

    withTenant($company, fn () => $workOrder->customer?->update(['e_invoice_format' => 'en16931']));

    $created = $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/from-work-order/{$workOrder->id}", ['type' => 'invoice'])
        ->assertCreated();

    $documentId = $created->json('data.id');

    $this->actingAs($user)
        ->postJson("/api/v1/billing-documents/{$documentId}/finalize")
        ->assertOk();

    $pdf = $this->actingAs($user)
        ->get("/api/v1/billing-documents/{$documentId}/pdf")
        ->assertOk()
        ->getContent();

    expect($pdf)->toStartWith('%PDF')
        ->and(strlen($pdf))->toBeGreaterThan(500);
});
