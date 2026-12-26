"use client";

import { useState } from "react";
import { Check } from "lucide-react";
import { HallMark, Input, LicensePlate, ParkedCar, carFrom } from "@werkstattos/ui";
import { PortalShell } from "@/components/portal/portal-shell";
import { formatEuro, useQuoteApproval, useSubmitQuoteApproval } from "@/lib/approvals/hooks";
import type { QuoteApprovalPreview } from "@/lib/approvals/api";

type ItemDecision = "approved" | "declined" | "pending";

function Frame({ portal, data, children }: { portal: boolean; data?: QuoteApprovalPreview; children: React.ReactNode }) {
  if (portal) {
    return (
      <PortalShell branding={data?.branding}>
        <div className="approval">{children}</div>
      </PortalShell>
    );
  }

  return (
    <div className="concrete min-h-screen">
      <header className="beam on-steel">
        <div className="beam-top steel">
          <p className="beam-brand">
            <HallMark className="beam-mark" />
            <span>
              <b>{data?.company.name ?? "Ihre Werkstatt"}</b>
              <small>Kostenvoranschlag</small>
            </span>
          </p>
        </div>
      </header>
      <main className="approval">{children}</main>
    </div>
  );
}

/** The estimate as the customer sees it, mostly on a phone. */
export function QuoteApprovalPage({ token, portal = false }: { token: string; portal?: boolean }) {
  const { data, isLoading, isError } = useQuoteApproval(token);
  const submit = useSubmitQuoteApproval(token);
  const [decisions, setDecisions] = useState<Record<string, ItemDecision>>({});
  const [comments, setComments] = useState<Record<string, string>>({});
  const [done, setDone] = useState(false);

  if (isLoading) {
    return (
      <Frame portal={portal}>
        <p className="font-semibold text-slate-700">Freigabe wird geladen…</p>
      </Frame>
    );
  }

  if (isError || !data) {
    return (
      <Frame portal={portal}>
        <h1>Link ungültig</h1>
        <p className="approval-lead">Der Freigabe-Link ist abgelaufen oder wurde bereits verwendet.</p>
      </Frame>
    );
  }

  const decisionOf = (id: string): ItemDecision => decisions[id] ?? "pending";
  const decide = (id: string, decision: ItemDecision) =>
    setDecisions((current) => ({ ...current, [id]: (current[id] ?? "pending") === decision ? "pending" : decision }));
  const idsWith = (decision: ItemDecision) => data.items.filter((item) => decisionOf(item.id) === decision).map((item) => item.id);

  const approved = idsWith("approved");
  const everything = approved.length === data.items.length;
  const total = data.items.filter((item) => decisionOf(item.id) === "approved").reduce((sum, item) => sum + item.line_total_cents, 0);
  const car = <ParkedCar car={carFrom(data.vehicle?.model, data.vehicle?.color, data.vehicle?.plate)} plate={data.vehicle?.plate} className="approval-car" />;

  if (done) {
    return (
      <Frame portal={portal} data={data}>
        {car}
        <h1>Vielen Dank!</h1>
        <p className="approval-lead">
          Ihre Entscheidung für Auftrag {data.work_order.number} ist in der Werkstatt angekommen.
        </p>
      </Frame>
    );
  }

  async function handleSubmit() {
    await submit.mutateAsync({ approvedItemIds: approved, declinedItemIds: idsWith("declined"), itemComments: comments });
    setDone(true);
  }

  return (
    <Frame portal={portal} data={data}>
      <div className="approval-head">
        <div>
          <h1>Kostenvoranschlag freigeben</h1>
          <p className="approval-lead">
            {data.customer_name ? `${data.customer_name}, bitte` : "Bitte"} wählen Sie, was wir machen sollen. Ohne Ihr Ja
            fangen wir nicht an.
          </p>
        </div>
        {car}
      </div>

      <p className="approval-order">
        <LicensePlate>{data.vehicle?.plate}</LicensePlate>
        <span>
          {data.vehicle?.model}, Auftrag {data.work_order.number}
        </span>
      </p>

      {data.photos.length > 0 ? (
        <section className="approval-photos" aria-label="Fotos">
          {data.photos.map((photo) => (
            <a key={photo.id} href={photo.download_url} target="_blank" rel="noreferrer">
              Foto: {photo.caption ?? photo.kind}
            </a>
          ))}
        </section>
      ) : null}

      <div className="approval-sheet">
        <button
          type="button"
          className="approval-all"
          onClick={() => setDecisions(everything ? {} : Object.fromEntries(data.items.map((item) => [item.id, "approved" as const])))}
        >
          {everything ? "Auswahl aufheben" : "Alle auswählen"}
        </button>
        <ul>
          {data.items.map((item) => {
            const decision = decisionOf(item.id);

            return (
              <li key={item.id} data-decision={decision}>
                <button type="button" aria-pressed={decision === "approved"} className="approval-item" onClick={() => decide(item.id, "approved")}>
                  <i aria-hidden>{decision === "approved" ? <Check className="size-5" strokeWidth={3.5} /> : null}</i>
                  <span>
                    <b>{item.title}</b>
                    {item.description ? <small>{item.description}</small> : null}
                    <small>
                      {item.type === "text" ? "Hinweis, zum Bestätigen antippen" : `${item.qty.toLocaleString("de-DE")} ${item.unit}`}
                    </small>
                  </span>
                  {item.type === "text" ? null : <strong>{formatEuro(item.line_total_cents)}</strong>}
                </button>
                {item.type === "text" ? null : (
                  <button type="button" aria-pressed={decision === "declined"} className="approval-no" onClick={() => decide(item.id, "declined")}>
                    {decision === "declined" ? "Abgelehnt, zurücknehmen" : "Ablehnen"}
                    <span className="sr-only">: {item.title}</span>
                  </button>
                )}
                {decision === "declined" ? (
                  <Input
                    className="mb-3"
                    placeholder="Kommentar für die Werkstatt"
                    aria-label={`Kommentar zu ${item.title}`}
                    value={comments[item.id] ?? ""}
                    onChange={(event) => setComments((current) => ({ ...current, [item.id]: event.target.value }))}
                  />
                ) : null}
              </li>
            );
          })}
        </ul>
      </div>

      <div className="approval-send">
        <p>
          <span>{approved.length ? `${approved.length} von ${data.items.length} ausgewählt` : "Noch nichts ausgewählt"}</span>
          <b aria-live="polite">{formatEuro(total)}</b>
        </p>
        <button type="button" disabled={approved.length === 0 || submit.isPending} onClick={() => void handleSubmit()}>
          {submit.isPending ? "Wird gesendet…" : "Ausgewählte Positionen freigeben"}
        </button>
        {submit.isError ? (
          <p role="alert" className="approval-error">
            Das Senden hat nicht geklappt. Bitte noch einmal versuchen.
          </p>
        ) : null}
      </div>

      <p className="approval-help">
        Sie möchten nichts davon oder haben eine Frage? {data.company.phone ? `Rufen Sie an: ${data.company.phone}` : "Rufen Sie unsere Werkstatt an."}
      </p>
    </Frame>
  );
}
