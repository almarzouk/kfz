"use client";

import Link from "next/link";
import { useState } from "react";
import {
  Badge,
  Button,
  Dialog,
  Input,
  Label,
  Textarea,
} from "@werkstattos/ui";
import {
  billingPreviewHtmlUrl,
  formatBillingCents,
  openBillingPdf,
} from "@/lib/billing/api";
import {
  useBillingDocument,
  useFinalizeBillingDocument,
  useSendBillingDocument,
  useUpdateBillingDocument,
} from "@/lib/billing/hooks";
import {
  billingStatusLabels,
  billingTypeLabels,
  type BillingDocumentType,
} from "@/lib/billing/types";

type BillingDocumentEditorProps = {
  documentId: string;
  basePath: "/rechnungen" | "/angebote";
  listLabel: string;
};

export function BillingDocumentEditor({
  documentId,
  basePath,
  listLabel,
}: BillingDocumentEditorProps) {
  const { data: document, isLoading, isError } = useBillingDocument(documentId);
  const updateDocument = useUpdateBillingDocument(documentId);
  const finalizeDocument = useFinalizeBillingDocument(documentId);
  const sendDocument = useSendBillingDocument(documentId);

  const [finalizeOpen, setFinalizeOpen] = useState(false);
  const [issueDate, setIssueDate] = useState("");
  const [serviceDate, setServiceDate] = useState("");
  const [dueDate, setDueDate] = useState("");
  const [validUntil, setValidUntil] = useState("");
  const [paymentTerms, setPaymentTerms] = useState("");
  const [footerText, setFooterText] = useState("");
  const [previewKey, setPreviewKey] = useState(0);
  const [openingPdf, setOpeningPdf] = useState(false);
  const [pdfError, setPdfError] = useState<string | null>(null);

  // Copy the loaded document into the form fields whenever a new document arrives.
  const [syncedDocument, setSyncedDocument] = useState<typeof document>(undefined);
  if (document && document !== syncedDocument) {
    setSyncedDocument(document);
    setIssueDate(document.issue_date ?? "");
    setServiceDate(document.service_date ?? "");
    setDueDate(document.due_date ?? "");
    setValidUntil(document.valid_until ?? "");
    setPaymentTerms(document.payment_terms ?? "");
    setFooterText(document.footer_text ?? "");
  }

  if (isLoading) {
    return <p className="px-6 py-8 text-sm text-slate-500">Lade Beleg…</p>;
  }

  if (isError || !document) {
    return <p className="px-6 py-8 text-sm text-red-600">Beleg nicht gefunden.</p>;
  }

  const isDraft = document.status === "draft";
  const canSend = document.status === "finalized" || document.status === "sent";
  const previewUrl = `${billingPreviewHtmlUrl(document.id)}?t=${previewKey}`;

  async function handleSave() {
    await updateDocument.mutateAsync({
      issue_date: issueDate || null,
      service_date: serviceDate || null,
      due_date: dueDate || null,
      valid_until: validUntil || null,
      payment_terms: paymentTerms || null,
      footer_text: footerText || null,
    });
    setPreviewKey((current) => current + 1);
  }

  async function handleFinalize() {
    if (isDraft) {
      await handleSave();
    }

    await finalizeDocument.mutateAsync();
    setFinalizeOpen(false);
    setPreviewKey((current) => current + 1);
  }

  return (
    <div className="flex h-full flex-col">
      <div className="border-b border-slate-200 bg-white px-6 py-4">
        <Link href={basePath} className="text-sm text-brand-700 hover:underline">
          ← {listLabel}
        </Link>
        <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 className="text-xl font-semibold text-slate-900">
              {document.number ?? "Entwurf"}
            </h1>
            <p className="text-sm text-slate-600">
              {billingTypeLabels[document.type as BillingDocumentType]}
              {document.customer?.display_name ? ` · ${document.customer.display_name}` : ""}
              {document.vehicle?.plate ? ` · ${document.vehicle.plate}` : ""}
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <Badge variant={isDraft ? "draft" : "secondary"}>
              {billingStatusLabels[document.status]}
            </Badge>
            {isDraft ? (
              <>
                <Button
                  variant="secondary"
                  onClick={() => void handleSave()}
                  disabled={updateDocument.isPending}
                >
                  Speichern
                </Button>
                <Button onClick={() => setFinalizeOpen(true)}>Finalisieren…</Button>
              </>
            ) : null}
            {canSend ? (
              <Button
                variant="secondary"
                onClick={() => void sendDocument.mutateAsync()}
                disabled={sendDocument.isPending}
              >
                {sendDocument.isPending ? "Sende…" : "Per E-Mail senden"}
              </Button>
            ) : null}
            {!isDraft ? (
              <Button
                variant="outline"
                disabled={openingPdf}
                onClick={() => {
                  setPdfError(null);
                  setOpeningPdf(true);
                  void openBillingPdf(document.id)
                    .catch(() => setPdfError("PDF konnte nicht geöffnet werden."))
                    .finally(() => setOpeningPdf(false));
                }}
              >
                {openingPdf ? "PDF wird geladen…" : "PDF öffnen"}
              </Button>
            ) : null}
          </div>
          {pdfError ? <p className="mt-2 text-sm text-rose-600">{pdfError}</p> : null}
        </div>
      </div>

      <div className="grid flex-1 gap-0 lg:grid-cols-2">
        <div className="space-y-4 border-r border-slate-200 p-6">
          <section className="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
            <h2 className="text-sm font-semibold text-slate-900">Kopfdaten</h2>
            <div className="grid gap-3 sm:grid-cols-2">
              <div>
                <Label htmlFor="issue_date">Rechnungsdatum</Label>
                <Input
                  id="issue_date"
                  type="date"
                  value={issueDate}
                  onChange={(event) => setIssueDate(event.target.value)}
                  disabled={!isDraft}
                />
              </div>
              <div>
                <Label htmlFor="service_date">Leistungsdatum</Label>
                <Input
                  id="service_date"
                  type="date"
                  value={serviceDate}
                  onChange={(event) => setServiceDate(event.target.value)}
                  disabled={!isDraft}
                />
              </div>
              {document.type === "invoice" || document.type === "credit_note" ? (
                <div>
                  <Label htmlFor="due_date">Fällig am</Label>
                  <Input
                    id="due_date"
                    type="date"
                    value={dueDate}
                    onChange={(event) => setDueDate(event.target.value)}
                    disabled={!isDraft}
                  />
                </div>
              ) : null}
              {document.type === "quote" ? (
                <div>
                  <Label htmlFor="valid_until">Gültig bis</Label>
                  <Input
                    id="valid_until"
                    type="date"
                    value={validUntil}
                    onChange={(event) => setValidUntil(event.target.value)}
                    disabled={!isDraft}
                  />
                </div>
              ) : null}
            </div>
            <div>
              <Label htmlFor="payment_terms">Zahlungsbedingungen</Label>
              <Textarea
                id="payment_terms"
                rows={2}
                value={paymentTerms}
                onChange={(event) => setPaymentTerms(event.target.value)}
                disabled={!isDraft}
              />
            </div>
            <div>
              <Label htmlFor="footer_text">Fußtext</Label>
              <Textarea
                id="footer_text"
                rows={3}
                value={footerText}
                onChange={(event) => setFooterText(event.target.value)}
                disabled={!isDraft}
              />
            </div>
          </section>

          <section className="rounded-xl border border-slate-200 bg-white p-4">
            <h2 className="mb-3 text-sm font-semibold text-slate-900">Positionen</h2>
            <div className="space-y-2">
              {(document.items ?? []).map((item) => (
                <div
                  key={item.id}
                  className="flex items-start justify-between gap-3 rounded-lg border border-slate-100 px-3 py-2 text-sm"
                >
                  <div>
                    <p className="font-medium text-slate-900">{item.title}</p>
                    <p className="text-slate-500">
                      {item.qty} {item.unit} · {item.vat_rate}% USt
                    </p>
                  </div>
                  <p className="font-medium text-slate-900">
                    {formatBillingCents(Math.round(Number(item.qty) * item.unit_price_cents))}
                  </p>
                </div>
              ))}
            </div>
            <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-sm">
              <span className="text-slate-600">Gesamt</span>
              <span className="text-base font-semibold text-slate-900">
                {formatBillingCents(document.totals?.gross_cents ?? 0)}
              </span>
            </div>
          </section>
        </div>

        <div className="flex min-h-[640px] flex-col bg-slate-50 p-4">
          <div className="mb-2 flex items-center justify-between">
            <h2 className="text-sm font-semibold text-slate-900">Vorschau</h2>
            <Button
              variant="ghost"
              size="sm"
              onClick={() => setPreviewKey((current) => current + 1)}
            >
              Aktualisieren
            </Button>
          </div>
          <iframe
            key={previewKey}
            title="Belegvorschau"
            src={previewUrl}
            className="min-h-0 flex-1 rounded-xl border border-slate-200 bg-white"
          />
        </div>
      </div>

      <Dialog
        open={finalizeOpen}
        onClose={() => setFinalizeOpen(false)}
        title="Beleg finalisieren"
        description="Beim Finalisieren wird eine lückenlose Nummer vergeben, das PDF archiviert und der Beleg gesperrt."
        footer={
          <>
            <Button variant="outline" onClick={() => setFinalizeOpen(false)}>
              Abbrechen
            </Button>
            <Button
              onClick={() => void handleFinalize()}
              disabled={finalizeDocument.isPending}
              loading={finalizeDocument.isPending}
            >
              Jetzt finalisieren
            </Button>
          </>
        }
      >
        <ul className="space-y-2 text-sm text-slate-700">
          <li>✓ Leistungsdatum gesetzt {serviceDate ? "" : "(fehlt)"}</li>
          <li>✓ Rechnungsdatum gesetzt {issueDate ? "" : "(fehlt)"}</li>
          <li>✓ Positionen vorhanden {(document.items?.length ?? 0) > 0 ? "" : "(fehlen)"}</li>
          <li>✓ PDF wird archiviert (write-once)</li>
        </ul>
      </Dialog>
    </div>
  );
}
