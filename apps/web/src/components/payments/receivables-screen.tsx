"use client";

import Link from "next/link";
import { useState } from "react";
import {
  Badge,
  Button,
  Dialog,
  EmptyState,
  Input,
  Label,
  PageHeader,
  Panel,
  Select,
  Skeleton,
  SkeletonTable,
  Split,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableRow,
  useUrlState,
} from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { formatBillingCents } from "@/lib/payments/api";
import {
  useCreateDunning,
  usePayments,
  useReceivablesAging,
  useRecordPayment,
} from "@/lib/payments/hooks";
import { formatDeDate } from "@/lib/format-date";
import { AGING, AGING_BUCKETS, type AgingBucket } from "@/lib/payments/aging";
import { paymentMethodLabels, type PaymentMethod, type ReceivableDocument } from "@/lib/payments/types";

function RecordPaymentDialog({
  document,
  open,
  onClose,
}: {
  document: ReceivableDocument | null;
  open: boolean;
  onClose: () => void;
}) {
  const recordPayment = useRecordPayment();
  const [method, setMethod] = useState<PaymentMethod>("ueberweisung");
  const [amountEuro, setAmountEuro] = useState("");
  const [paidAt, setPaidAt] = useState(new Date().toISOString().slice(0, 10));
  const [reference, setReference] = useState("");

  async function handleSubmit() {
    if (!document) return;

    const amountCents = Math.round(Number.parseFloat(amountEuro.replace(",", ".")) * 100);

    await recordPayment.mutateAsync({
      documentId: document.id,
      input: {
        method,
        amount_cents: amountCents,
        paid_at: paidAt,
        reference: reference || undefined,
      },
    });

    onClose();
  }

  return (
    <Dialog
      open={open}
      onClose={onClose}
      title="Zahlung erfassen"
      description={document ? `${document.number ?? "Rechnung"} · offen ${formatBillingCents(document.open_cents)}` : undefined}
      footer={
        <>
          <Button variant="outline" onClick={onClose}>Abbrechen</Button>
          <Button loading={recordPayment.isPending} onClick={() => void handleSubmit()}>
            Zahlung speichern
          </Button>
        </>
      }
    >
      <div className="grid gap-4">
        <Label htmlFor="method">
          Zahlungsart
          <Select id="method" value={method} onChange={(event) => setMethod(event.target.value as PaymentMethod)}>
            {Object.entries(paymentMethodLabels).map(([value, label]) => (
              <option key={value} value={value}>{label}</option>
            ))}
          </Select>
        </Label>
        <Label htmlFor="amount">
          Betrag (EUR)
          <Input
            id="amount"
            inputMode="decimal"
            placeholder="0,00"
            value={amountEuro}
            onChange={(event) => setAmountEuro(event.target.value)}
          />
        </Label>
        <Label htmlFor="paid_at">
          Zahlungsdatum
          <Input id="paid_at" type="date" value={paidAt} onChange={(event) => setPaidAt(event.target.value)} />
        </Label>
        <Label htmlFor="reference">
          Referenz
          <Input id="reference" value={reference} onChange={(event) => setReference(event.target.value)} />
        </Label>
      </div>
    </Dialog>
  );
}

export function ReceivablesScreen() {
  const { data: aging, isLoading: agingLoading } = useReceivablesAging();
  const { data: payments, isLoading: paymentsLoading } = usePayments();
  const createDunning = useCreateDunning();
  const [paymentTarget, setPaymentTarget] = useState<ReceivableDocument | null>(null);
  const [bucket, setBucket] = useUrlState<AgingBucket | "">("alter", "", ["", ...AGING_BUCKETS]);
  const documents = (aging?.documents ?? []).filter((document) => !bucket || document.aging_bucket === bucket);

  return (
    <div className="flex flex-col gap-5">
      <PageHeader
        title="Zahlungen"
        description="Was noch offen ist, seit wann, und was zuletzt eingegangen ist."
      />

      {aging ? (
        <Panel
          title={`${formatBillingCents(aging.total_open_cents)} offen`}
          note="Nach Alter der Forderung. Ein Klick zeigt nur diese Rechnungen."
          table={{
            head: ["Alter", "Rechnungen", "Offen"],
            rows: AGING_BUCKETS.map((key) => [AGING[key].label, aging.buckets[key].count, formatBillingCents(aging.buckets[key].open_cents)]),
          }}
        >
          <Split
            label="Offene Beträge nach Alter"
            format={formatBillingCents}
            picked={bucket || null}
            onPick={(key) => setBucket(key === bucket ? "" : (key as AgingBucket))}
            parts={AGING_BUCKETS.map((key) => ({ key, label: AGING[key].label, value: aging.buckets[key].open_cents, color: AGING[key].color }))}
          />
        </Panel>
      ) : (
        <Skeleton className="h-40 w-full rounded-xl" />
      )}

      <section className="space-y-3">
        <h2 className="text-lg font-extrabold tracking-tight">
          {bucket ? `Offene Posten: ${AGING[bucket].label}` : "Offene Posten"}
        </h2>

        {agingLoading ? (
          <SkeletonTable rows={5} />
        ) : !documents.length ? (
          <EmptyState title="Keine offenen Posten" description="Alle Rechnungen sind beglichen." />
        ) : (
          <TableContainer>
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Rechnung</TableHeaderCell>
                  <TableHeaderCell>Kunde</TableHeaderCell>
                  <TableHeaderCell>Fällig</TableHeaderCell>
                  <TableHeaderCell>Status</TableHeaderCell>
                  <TableHeaderCell className="text-right">Offen</TableHeaderCell>
                  <TableHeaderCell>Aktionen</TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {documents.map((document) => (
                  <TableRow key={document.id}>
                    <TableCell>
                      <Link href={`/rechnungen/${document.id}`} className="font-medium text-brand-700 hover:underline">
                        {document.number ?? "–"}
                      </Link>
                    </TableCell>
                    <TableCell>{document.customer_name ?? "–"}</TableCell>
                    <TableCell>{formatDeDate(document.due_date)}</TableCell>
                    <TableCell>
                      <Badge variant={document.days_overdue > 0 ? "destructive" : "secondary"}>
                        {document.days_overdue > 0 ? `${document.days_overdue} ${document.days_overdue === 1 ? "Tag" : "Tage"} überfällig` : "noch nicht fällig"}
                      </Badge>
                    </TableCell>
                    <TableCell className="text-right font-medium">{formatBillingCents(document.open_cents)}</TableCell>
                    <TableCell>
                      <div className="flex flex-wrap gap-2">
                        <Can permission="payments.manage">
                          <Button size="sm" variant="outline" onClick={() => setPaymentTarget(document)}>
                            Zahlung
                          </Button>
                        </Can>
                        <Can permission="dunning.manage">
                          <Button
                            size="sm"
                            variant="ghost"
                            disabled={createDunning.isPending}
                            onClick={() =>
                              void createDunning.mutateAsync({
                                documentId: document.id,
                                level: Math.max(document.dunning_level + 1, 2),
                                feeCents: 500,
                              })
                            }
                          >
                            Mahnung
                          </Button>
                        </Can>
                      </div>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </TableContainer>
        )}
      </section>

      <section className="space-y-3">
        <h2 className="text-lg font-extrabold tracking-tight">Zuletzt eingegangen</h2>
        {paymentsLoading ? (
          <SkeletonTable rows={4} />
        ) : !payments?.data.length ? (
          <EmptyState title="Noch nichts eingegangen" description="Erfasste Zahlungseingänge erscheinen hier." />
        ) : (
          <TableContainer>
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Datum</TableHeaderCell>
                  <TableHeaderCell>Rechnung</TableHeaderCell>
                  <TableHeaderCell>Art</TableHeaderCell>
                  <TableHeaderCell className="text-right">Betrag</TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {payments.data.map((payment) => (
                  <TableRow key={payment.id}>
                    <TableCell>{formatDeDate(payment.paid_at)}</TableCell>
                    <TableCell>{payment.document?.number ?? "–"}</TableCell>
                    <TableCell>{paymentMethodLabels[payment.method]}</TableCell>
                    <TableCell className="text-right font-medium">{formatBillingCents(payment.amount_cents)}</TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </TableContainer>
        )}
      </section>

      <RecordPaymentDialog
        document={paymentTarget}
        open={paymentTarget !== null}
        onClose={() => setPaymentTarget(null)}
      />
    </div>
  );
}
