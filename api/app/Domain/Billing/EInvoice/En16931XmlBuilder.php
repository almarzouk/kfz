<?php

namespace App\Domain\Billing\EInvoice;

use App\Models\BillingDocument;
use App\Models\Company;

final class En16931XmlBuilder
{
    public function build(BillingDocument $document, Company $company): string
    {
        $document->loadMissing(['items', 'customer']);
        $customer = $document->customer_snapshot ?? [];
        $totals = $document->totals ?? [];
        $grossCents = (int) ($totals['gross_cents'] ?? 0);
        $netCents = (int) ($totals['net_cents'] ?? 0);
        $taxCents = (int) ($totals['tax_cents'] ?? max(0, $grossCents - $netCents));
        $issueDate = $document->issue_date?->format('Ymd') ?? now()->format('Ymd');
        $invoiceNumber = htmlspecialchars((string) ($document->number ?? $document->id), ENT_XML1);
        $sellerName = htmlspecialchars($company->legal_name ?? $company->name, ENT_XML1);
        $buyerName = htmlspecialchars((string) ($customer['display_name'] ?? $customer['company_name'] ?? 'Kunde'), ENT_XML1);
        $lineItems = '';

        foreach ($document->items as $index => $item) {
            if ($item->type === 'text') {
                continue;
            }

            $lineNet = (int) round(((int) $item->unit_price_cents * (float) $item->qty) * (1 - ((float) $item->discount_percent / 100)));
            $position = $index + 1;
            $title = htmlspecialchars((string) $item->title, ENT_XML1);
            $lineItems .= <<<XML
      <ram:IncludedSupplyChainTradeLineItem>
        <ram:AssociatedDocumentLineDocument><ram:LineID>{$position}</ram:LineID></ram:AssociatedDocumentLineDocument>
        <ram:SpecifiedTradeProduct><ram:Name>{$title}</ram:Name></ram:SpecifiedTradeProduct>
        <ram:SpecifiedLineTradeAgreement>
          <ram:NetPriceProductTradePrice><ram:ChargeAmount>{$this->money($item->unit_price_cents)}</ram:ChargeAmount></ram:NetPriceProductTradePrice>
        </ram:SpecifiedLineTradeAgreement>
        <ram:SpecifiedLineTradeDelivery><ram:BilledQuantity unitCode="C62">{$item->qty}</ram:BilledQuantity></ram:SpecifiedLineTradeDelivery>
        <ram:SpecifiedLineTradeSettlement>
          <ram:ApplicableTradeTax><ram:TypeCode>VAT</ram:TypeCode><ram:CategoryCode>S</ram:CategoryCode><ram:RateApplicablePercent>{$item->vat_rate}</ram:RateApplicablePercent></ram:ApplicableTradeTax>
          <ram:SpecifiedTradeSettlementLineMonetarySummation><ram:LineTotalAmount>{$this->money($lineNet)}</ram:LineTotalAmount></ram:SpecifiedTradeSettlementLineMonetarySummation>
        </ram:SpecifiedLineTradeSettlement>
      </ram:IncludedSupplyChainTradeLineItem>
XML;
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rsm:CrossIndustryInvoice xmlns:rsm="urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100"
  xmlns:ram="urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100"
  xmlns:udt="urn:un:unece:uncefact:data:standard:UnqualifiedDataType:100">
  <rsm:ExchangedDocumentContext>
    <ram:GuidelineSpecifiedDocumentContextParameter><ram:ID>urn:cen.eu:en16931:2017#compliant#urn:factur-x.eu:1p0:basic</ram:ID></ram:GuidelineSpecifiedDocumentContextParameter>
  </rsm:ExchangedDocumentContext>
  <rsm:ExchangedDocument>
    <ram:ID>{$invoiceNumber}</ram:ID>
    <ram:TypeCode>380</ram:TypeCode>
    <ram:IssueDateTime><udt:DateTimeString format="102">{$issueDate}</udt:DateTimeString></ram:IssueDateTime>
  </rsm:ExchangedDocument>
  <rsm:SupplyChainTradeTransaction>
{$lineItems}
    <ram:ApplicableHeaderTradeAgreement>
      <ram:SellerTradeParty><ram:Name>{$sellerName}</ram:Name></ram:SellerTradeParty>
      <ram:BuyerTradeParty><ram:Name>{$buyerName}</ram:Name></ram:BuyerTradeParty>
    </ram:ApplicableHeaderTradeAgreement>
    <ram:ApplicableHeaderTradeSettlement>
      <ram:InvoiceCurrencyCode>EUR</ram:InvoiceCurrencyCode>
      <ram:ApplicableTradeTax><ram:TypeCode>VAT</ram:TypeCode><ram:CategoryCode>S</ram:CategoryCode><ram:RateApplicablePercent>19.00</ram:RateApplicablePercent><ram:CalculatedAmount>{$this->money($taxCents)}</ram:CalculatedAmount><ram:BasisAmount>{$this->money($netCents)}</ram:BasisAmount></ram:ApplicableTradeTax>
      <ram:SpecifiedTradeSettlementHeaderMonetarySummation>
        <ram:LineTotalAmount>{$this->money($netCents)}</ram:LineTotalAmount>
        <ram:TaxBasisTotalAmount>{$this->money($netCents)}</ram:TaxBasisTotalAmount>
        <ram:TaxTotalAmount currencyID="EUR">{$this->money($taxCents)}</ram:TaxTotalAmount>
        <ram:GrandTotalAmount>{$this->money($grossCents)}</ram:GrandTotalAmount>
        <ram:DuePayableAmount>{$this->money($grossCents)}</ram:DuePayableAmount>
      </ram:SpecifiedTradeSettlementHeaderMonetarySummation>
    </ram:ApplicableHeaderTradeSettlement>
  </rsm:SupplyChainTradeTransaction>
</rsm:CrossIndustryInvoice>
XML;
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
