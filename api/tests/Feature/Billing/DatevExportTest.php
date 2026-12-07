<?php

use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\Datev\GenerateDatevExport;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\Customer;
use App\Support\Platform\DefaultCompanySettings;
use Illuminate\Support\Carbon;

test('datev export produces deterministic extf csv for fixture month', function () {
    fakeGotenbergBillingPdf();
    Carbon::setTestNow('2026-01-20 10:00:00');

    $company = Company::factory()->create();
    $settings = $company->settings ?? DefaultCompanySettings::base();
    $settings['datev'] = [
        'berater_nr' => '1001',
        'mandant_nr' => '2002',
        'accounts' => [
            'revenue_19' => '8400',
            'debitor_default' => '10000',
            'bank' => '1200',
        ],
        'locked_periods' => [],
    ];
    $company->update(['settings' => $settings]);

    $customer = withTenant($company, fn () => Customer::factory()->create([
        'company_id' => $company->id,
        'type' => 'private',
        'first_name' => 'Max',
        'last_name' => 'Mustermann',
    ]));

    withTenant($company, function () use ($company, $customer): void {
        $document = BillingDocument::factory()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'type' => BillingDocumentType::Invoice,
            'status' => BillingDocumentStatus::Draft,
            'issue_date' => '2026-01-15',
            'totals' => ['net_cents' => 10000, 'gross_cents' => 11900, 'tax_cents' => 1900],
        ]);

        BillingDocumentItem::factory()->create([
            'company_id' => $company->id,
            'document_id' => $document->id,
            'type' => 'fee',
            'title' => 'Arbeit',
            'unit_price_cents' => 10000,
            'qty' => 1,
            'vat_rate' => 19,
        ]);

        app(FinalizeBillingDocument::class)->execute($company, $document);
    });

    $first = withTenant($company, fn () => app(GenerateDatevExport::class)->execute($company, 2026, 1));
    $second = withTenant($company, fn () => app(GenerateDatevExport::class)->execute($company, 2026, 1));

    expect($first['checksum'])->toBe($second['checksum'])
        ->and(file_get_contents($first['zip_path']))->toBe(file_get_contents($second['zip_path']));

    $zip = new ZipArchive;
    $zip->open($first['zip_path']);
    $csv = $zip->getFromName('EXTF_Buchungsstapel_2026-01.csv');
    $zip->close();

    $fixture = file_get_contents(base_path('tests/fixtures/datev/buchungsstapel-2026-01.csv'));

    expect($csv)->toBe($fixture);

    Carbon::setTestNow();
});
