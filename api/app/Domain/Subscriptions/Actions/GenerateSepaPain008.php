<?php

namespace App\Domain\Subscriptions\Actions;

use App\Models\Company;
use App\Models\CustomerSubscription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final class GenerateSepaPain008
{
    /**
     * @return array{filename: string, xml: string}
     */
    public function execute(Company $company, Carbon $collectionDate): array
    {
        $subscriptions = CustomerSubscription::query()
            ->with('customer')
            ->where('status', CustomerSubscription::STATUS_ACTIVE)
            ->whereNotNull('payment')
            ->get()
            ->filter(fn (CustomerSubscription $sub): bool => filled($sub->payment['iban'] ?? null));

        $msgId = 'WOS-'.now()->format('YmdHis');
        $creditorName = htmlspecialchars($company->legal_name ?? $company->name, ENT_XML1);
        $creditorIban = htmlspecialchars((string) ($company->settings['sepa_creditor_iban'] ?? 'DE00000000000000000000'), ENT_XML1);
        $creditorBic = htmlspecialchars((string) ($company->settings['sepa_creditor_bic'] ?? 'COBADEFFXXX'), ENT_XML1);
        $creditorId = htmlspecialchars((string) ($company->settings['sepa_creditor_id'] ?? 'DE98ZZZ09999999999'), ENT_XML1);

        $transactions = '';
        $totalCents = 0;
        $count = 0;

        foreach ($subscriptions as $subscription) {
            $amount = (int) ($subscription->product_snapshot['price_cents'] ?? 0);
            if ($amount <= 0) {
                continue;
            }

            $totalCents += $amount;
            $count++;
            $endToEnd = Str::upper(Str::substr($subscription->id, 0, 35));
            $mandate = htmlspecialchars((string) ($subscription->payment['mandate_ref'] ?? $subscription->id), ENT_XML1);
            $iban = htmlspecialchars((string) $subscription->payment['iban'], ENT_XML1);
            $name = htmlspecialchars(trim(($subscription->customer->first_name ?? '').' '.($subscription->customer->last_name ?? '')), ENT_XML1);
            $amountFormatted = number_format($amount / 100, 2, '.', '');

            $transactions .= <<<XML
          <DrctDbtTxInf>
            <PmtId><EndToEndId>{$endToEnd}</EndToEndId></PmtId>
            <InstdAmt Ccy="EUR">{$amountFormatted}</InstdAmt>
            <DrctDbtTx>
              <MndtRltdInf>
                <MndtId>{$mandate}</MndtId>
                <DtOfSgntr>{$subscription->started_at->toDateString()}</DtOfSgntr>
              </MndtRltdInf>
            </DrctDbtTx>
            <DbtrAgt><FinInstnId/></DbtrAgt>
            <Dbtr><Nm>{$name}</Nm></Dbtr>
            <DbtrAcct><Id><IBAN>{$iban}</IBAN></Id></DbtrAcct>
            <RmtInf><Ustrd>Abo {$subscription->product_snapshot['name']}</Ustrd></RmtInf>
          </DrctDbtTxInf>
XML;
        }

        $ctrlSum = number_format($totalCents / 100, 2, '.', '');
        $collection = $collectionDate->toDateString();

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Document xmlns="urn:iso:std:iso:20022:tech:xsd:pain.008.001.02">
  <CstmrDrctDbtInitn>
    <GrpHdr>
      <MsgId>{$msgId}</MsgId>
      <CreDtTm>{$collectionDate->toIso8601String()}</CreDtTm>
      <NbOfTxs>{$count}</NbOfTxs>
      <CtrlSum>{$ctrlSum}</CtrlSum>
      <InitgPty><Nm>{$creditorName}</Nm></InitgPty>
    </GrpHdr>
    <PmtInf>
      <PmtInfId>{$msgId}-PMT</PmtInfId>
      <PmtMtd>DD</PmtMtd>
      <NbOfTxs>{$count}</NbOfTxs>
      <CtrlSum>{$ctrlSum}</CtrlSum>
      <PmtTpInf><SvcLvl><Cd>SEPA</Cd></SvcLvl><LclInstrm><Cd>CORE</Cd></LclInstrm><SeqTp>RCUR</SeqTp></PmtTpInf>
      <ReqdColltnDt>{$collection}</ReqdColltnDt>
      <Cdtr><Nm>{$creditorName}</Nm></Cdtr>
      <CdtrAcct><Id><IBAN>{$creditorIban}</IBAN></Id></CdtrAcct>
      <CdtrAgt><FinInstnId><BIC>{$creditorBic}</BIC></FinInstnId></CdtrAgt>
      <ChrgBr>SLEV</ChrgBr>
      <CdtrSchmeId><Id><PrvtId><Othr><Id>{$creditorId}</Id><SchmeNm><Prtry>SEPA</Prtry></SchmeNm></Othr></PrvtId></Id></CdtrSchmeId>
{$transactions}
    </PmtInf>
  </CstmrDrctDbtInitn>
</Document>
XML;

        return [
            'filename' => "sepa-{$collectionDate->format('Y-m-d')}.xml",
            'xml' => $xml,
        ];
    }
}
