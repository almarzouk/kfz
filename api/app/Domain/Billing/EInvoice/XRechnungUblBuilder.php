<?php

namespace App\Domain\Billing\EInvoice;

use App\Models\BillingDocument;
use App\Models\Company;

final class XRechnungUblBuilder
{
    public function __construct(private readonly En16931XmlBuilder $en16931) {}

    public function build(BillingDocument $document, Company $company): string
    {
        $document->loadMissing(['customer']);
        $customer = $document->customer;
        $snapshot = $document->customer_snapshot ?? [];
        $leitwegId = htmlspecialchars(
            (string) ($customer?->leitweg_id ?? $snapshot['leitweg_id'] ?? ''),
            ENT_XML1,
        );
        $invoiceNumber = htmlspecialchars((string) ($document->number ?? $document->id), ENT_XML1);
        $issueDate = $document->issue_date?->format('Y-m-d') ?? now()->toDateString();
        $gross = number_format(((int) ($document->totals['gross_cents'] ?? 0)) / 100, 2, '.', '');
        $seller = htmlspecialchars($company->legal_name ?? $company->name, ENT_XML1);
        $buyer = htmlspecialchars((string) ($snapshot['display_name'] ?? 'Kunde'), ENT_XML1);

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
  xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
  xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
  <cbc:CustomizationID>urn:cen.eu:en16931:2017#compliant#urn:xeinkauf.de:kosit:standard:xrechnung_2.0</cbc:CustomizationID>
  <cbc:ID>{$invoiceNumber}</cbc:ID>
  <cbc:IssueDate>{$issueDate}</cbc:IssueDate>
  <cbc:InvoiceTypeCode>380</cbc:InvoiceTypeCode>
  <cbc:DocumentCurrencyCode>EUR</cbc:DocumentCurrencyCode>
  <cbc:BuyerReference>{$leitwegId}</cbc:BuyerReference>
  <cac:AccountingSupplierParty><cac:Party><cac:PartyName><cbc:Name>{$seller}</cbc:Name></cac:PartyName></cac:Party></cac:AccountingSupplierParty>
  <cac:AccountingCustomerParty><cac:Party><cac:PartyName><cbc:Name>{$buyer}</cbc:Name></cac:PartyName></cac:Party></cac:AccountingCustomerParty>
  <cac:LegalMonetaryTotal><cbc:PayableAmount currencyID="EUR">{$gross}</cbc:PayableAmount></cac:LegalMonetaryTotal>
</Invoice>
XML;
    }
}
