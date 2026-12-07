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
  Select,
  SkeletonTable,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableRow,
} from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { formatBillingCents } from "@/lib/payments/api";
import {
  useCreateDunning,
  usePayments,
  useReceivablesAging,
  useRecordPayment,
} from "@/lib/payments/hooks";
import { paymentMethodLabels, type PaymentMethod, type ReceivableDocument } from "@/lib/payments/types";

function AgingCards() {
  const { data, isLoading } = useReceivablesAging();

  if (isLoading || !data) {
    return <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">{Array.from({ length: 5 }).map((_, index) => (
      <div key={index} className="h-24 animate-pulse rounded-xl bg-slate-100" />
    ))}</div>;
  }

  const entries = Object.entries(data.buckets) as Array<[string, { label: string; count: number; open_cents: number }]>;

  return (
    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
      {entries.map(([key, bucket]) => (
        <div key={key} className="rounded-xl border border-slate-200 bg-white p-4">
          <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">{bucket.label}</p>
          <p className="mt-2 text-xl font-semibold text-slate-900">{formatBillingCents(bucket.open_cents)}</p>
          <p className="text-sm text-slate-500">{bucket.count} offen</p>
        </div>
      ))}
    </div>
  );
}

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

  return (
    <div className="flex flex-col gap-5">
      <PageHeader
        title="Zahlungen & Forderungen"
        description="Offene Posten, Zahlungseingänge und Mahnwesen."
      />

      <AgingCards />

      <section className="space-y-3">
        <div className="flex items-center justify-between">
          <h2 className="text-sm font-semibold text-slate-900">Offene Posten</h2>
          {!agingLoading && aging ? (
            <p className="text-sm text-slate-500">
              Gesamt offen: {formatBillingCents(aging.total_open_cents)}
            </p>
          ) : null}
        </div>

        {agingLoading ? (
          <SkeletonTable rows={5} />
        ) : !aging?.documents.length ? (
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
                {aging.documents.map((document) => (
                  <TableRow key={document.id}>
                    <TableCell>
                      <Link href={`/rechnungen/${document.id}`} className="font-medium text-brand-700 hover:underline">
                        {document.number ?? "—"}
                      </Link>
                    </TableCell>
                    <TableCell>{document.customer_name ?? "—"}</TableCell>
                    <TableCell>{document.due_date ?? "—"}</TableCell>
                    <TableCell>
                      <Badge variant={document.days_overdue > 0 ? "destructive" : "secondary"}>
                        {document.days_overdue > 0 ? `${document.days_overdue} Tage überfällig` : document.status}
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
        <h2 className="text-sm font-semibold text-slate-900">Letzte Zahlungen</h2>
        {paymentsLoading ? (
          <SkeletonTable rows={4} />
        ) : !payments?.data.length ? (
          <EmptyState title="Noch keine Zahlungen" description="Erfasste Zahlungseingänge erscheinen hier." />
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
                    <TableCell>{payment.paid_at}</TableCell>
                    <TableCell>{payment.document?.number ?? "—"}</TableCell>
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
