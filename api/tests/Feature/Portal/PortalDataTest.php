<?php

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Portal\Gdpr\AnonymizeCustomer;
use App\Domain\Portal\Gdpr\ExportCustomerData;
use App\Models\BillingDocument;
use App\Models\BillingDocumentFile;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

test('portal lists only the authenticated customers vehicles and invoices', function () {
    $company = Company::factory()->create();
    $customerA = withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));
    $customerB = withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));

    $ownVehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customerA->id,
        'plate' => 'B-OWN 1',
    ]));

    $otherVehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customerB->id,
        'plate' => 'B-OTHER 1',
    ]));

    withTenant($company, fn () => BillingDocument::factory()->finalized()->create([
        'company_id' => $company->id,
        'customer_id' => $customerA->id,
        'type' => BillingDocumentType::Invoice,
        'status' => BillingDocumentStatus::Sent,
    ]));

    withTenant($company, fn () => BillingDocument::factory()->finalized()->create([
        'company_id' => $company->id,
        'customer_id' => $customerB->id,
        'type' => BillingDocumentType::Invoice,
        'status' => BillingDocumentStatus::Sent,
    ]));

    actingAsPortal($company, $customerA);

    $this->getJson('/api/v1/portal/vehicles')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ownVehicle->id);

    $this->getJson('/api/v1/portal/invoices')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/portal/vehicles/'.$otherVehicle->id.'/timeline')
        ->assertNotFound();
});

test('portal shows where the own vehicles are and nothing of other customers', function () {
    $company = Company::factory()->create();
    $customer = withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));
    $stranger = withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));

    withTenant($company, function () use ($company, $customer, $stranger): void {
        foreach ([[$customer, 'B-OWN 1', 'kva_versendet'], [$stranger, 'B-OTHER 1', 'in_arbeit']] as [$owner, $plate, $status]) {
            $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'customer_id' => $owner->id, 'plate' => $plate]);
            WorkOrder::factory()->create([
                'company_id' => $company->id, 'customer_id' => $owner->id, 'vehicle_id' => $vehicle->id, 'status' => $status,
            ]);
        }
    });

    actingAsPortal($company, $customer);

    $this->getJson('/api/v1/portal/visits')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.plate', 'B-OWN 1')
        ->assertJsonPath('data.0.order.step', 'approval')
        ->assertJsonPath('data.0.appointment', null)
        ->assertJsonMissingPath('data.0.order.totals');
});

test('portal consent toggle writes a consent row with portal source', function () {
    $company = Company::factory()->create();
    $customer = withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));

    actingAsPortal($company, $customer);

    $this->postJson('/api/v1/portal/consents', [
        'channel' => 'sms',
        'granted' => true,
    ])->assertOk()
        ->assertJsonPath('data.sms.granted', true);

    withTenant($company, function () use ($customer): void {
        expect(CustomerConsent::query()
            ->where('customer_id', $customer->id)
            ->where('channel', 'sms')
            ->where('source', 'portal')
            ->exists())->toBeTrue();
    });
});

test('portal export zip contains json and archived invoice pdf', function () {
    Storage::fake('invoices_archive');

    $company = Company::factory()->create();
    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'email' => 'export@example.com',
    ]));

    $document = withTenant($company, fn () => BillingDocument::factory()->invoice()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'status' => BillingDocumentStatus::Draft,
    ]));

    $fileId = (string) Str::uuid7();
    $path = $company->id.'/billing/'.$document->id.'/'.$fileId.'/RE-2026-00001.pdf';
    Storage::disk('invoices_archive')->put($path, '%PDF-1.4 export-fixture');

    withTenant($company, function () use ($document, $fileId, $path): void {
        BillingDocumentFile::query()->create([
            'id' => $fileId,
            'document_id' => $document->id,
            'kind' => BillingDocumentFile::KIND_PDF,
            'disk' => 'invoices_archive',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size_bytes' => 20,
        ]);

        $document->update([
            'pdf_media_id' => $fileId,
            'status' => BillingDocumentStatus::Sent,
            'number' => 'RE-2026-00001',
            'finalized_at' => now(),
            'integrity_hash' => hash('sha256', 'export-fixture'),
            'customer_snapshot' => ['display_name' => 'Export Kunde'],
        ]);
    });

    actingAsPortal($company, $customer);

    $zipPath = withTenant($company, fn () => app(ExportCustomerData::class)->toZipPath($customer));

    $zip = new ZipArchive;
    expect($zip->open($zipPath))->toBeTrue();
    expect($zip->locateName('export.json'))->not->toBeFalse();

    $json = json_decode((string) file_get_contents('zip://'.$zipPath.'#export.json'), true, 512, JSON_THROW_ON_ERROR);
    expect($json['customer']['email'])->toBe('export@example.com')
        ->and(collect($json['invoices'])->pluck('number'))->toContain($document->number);

    $pdfEntries = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        if (str_starts_with($zip->getNameIndex($i), 'invoices/')) {
            $pdfEntries++;
        }
    }

    expect($pdfEntries)->toBe(1);
    $zip->close();
    @unlink($zipPath);

    $this->get('/api/v1/portal/gdpr/export')->assertOk();
});

test('anonymize keeps finalized invoice snapshot readable while scrubbing customer pii', function () {
    $company = Company::factory()->create();
    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'first_name' => 'Max',
        'last_name' => 'Mustermann',
        'email' => 'max@example.com',
        'phone' => '+491234',
    ]));

    $snapshot = ['display_name' => 'Max Mustermann', 'email' => 'max@example.com'];

    $invoice = withTenant($company, fn () => BillingDocument::factory()->finalized()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'customer_snapshot' => $snapshot,
        'type' => BillingDocumentType::Invoice,
        'status' => BillingDocumentStatus::Paid,
    ]));

    withTenant($company, fn () => app(AnonymizeCustomer::class)->execute($customer));

    withTenant($company, function () use ($customer, $invoice, $snapshot): void {
        $customer->refresh();
        $invoice->refresh();

        expect($customer->email)->toBeNull()
            ->and($customer->anonymized_at)->not->toBeNull()
            ->and($invoice->customer_snapshot)->toBe($snapshot);
    });
});

test('portal vehicle timeline includes only customer-shared media', function () {
    $company = Company::factory()->create();
    $customer = withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));
    $vehicle = withTenant($company, fn () => Vehicle::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
    ]));
    $workOrder = withTenant($company, fn () => WorkOrder::factory()->create([
        'company_id' => $company->id,
        'customer_id' => $customer->id,
        'vehicle_id' => $vehicle->id,
    ]));

    withTenant($company, function () use ($company, $workOrder): void {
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
    });

    actingAsPortal($company, $customer);

    $response = $this->getJson('/api/v1/portal/vehicles/'.$vehicle->id.'/timeline')
        ->assertOk();

    $items = collect($response->json('data.items'));
    $workOrderItem = $items->firstWhere('type', 'work_order');

    expect($workOrderItem)->not->toBeNull()
        ->and($workOrderItem['meta']['photos'])->toHaveCount(1)
        ->and($workOrderItem['meta']['photos'][0]['caption'])->toBe('Sichtbar');
});

test('portal deletion request can be submitted once', function () {
    $company = Company::factory()->create();
    $customer = withTenant($company, fn () => Customer::factory()->create(['company_id' => $company->id]));
    actingAsPortal($company, $customer);

    $this->postJson('/api/v1/portal/gdpr/deletion-request', [
        'reason' => 'Nicht mehr benötigt',
    ])->assertCreated();

    $this->postJson('/api/v1/portal/gdpr/deletion-request')
        ->assertUnprocessable();
});
