"use client";

import { Button, Checkbox, Input } from "@werkstattos/ui";
import { useMemo, useState } from "react";
import { PortalShell } from "@/components/portal/portal-shell";
import { formatEuro, useQuoteApproval, useSubmitQuoteApproval } from "@/lib/approvals/hooks";

type ItemDecision = "approved" | "declined" | "pending";

export function QuoteApprovalPage({ token, portal = false }: { token: string; portal?: boolean }) {
  const { data, isLoading, isError } = useQuoteApproval(token);
  const submit = useSubmitQuoteApproval(token);
  const [decisions, setDecisions] = useState<Record<string, ItemDecision>>({});
  const [comments, setComments] = useState<Record<string, string>>({});
  const [done, setDone] = useState(false);

  const resolvedDecisions = useMemo(() => {
    if (!data) {
      return {};
    }

    const next: Record<string, ItemDecision> = { ...decisions };

    for (const item of data.items) {
      next[item.id] ??= "pending";
    }

    return next;
  }, [data, decisions]);

  const Wrapper = portal ? PortalShell : "div";
  const wrapperProps = portal ? { branding: data?.branding } : { className: "min-h-screen bg-slate-50" };

  if (isLoading) {
    return (
      <Wrapper {...wrapperProps}>
        <main className="mx-auto max-w-lg px-4 py-8">
          <p className="text-sm text-slate-500">Freigabe wird geladen…</p>
        </main>
      </Wrapper>
    );
  }

  if (isError || !data) {
    return (
      <Wrapper {...wrapperProps}>
        <main className="mx-auto max-w-lg px-4 py-8">
          <h1 className="text-xl font-semibold text-slate-900">Link ungültig</h1>
          <p className="mt-2 text-sm text-slate-600">
            Der Freigabe-Link ist abgelaufen oder wurde bereits verwendet.
          </p>
        </main>
      </Wrapper>
    );
  }

  if (done) {
    return (
      <Wrapper {...wrapperProps}>
        <main className="mx-auto max-w-lg px-4 py-8">
          <h1 className="text-xl font-semibold text-slate-900">Vielen Dank!</h1>
          <p className="mt-2 text-sm text-slate-600">
            Ihre Entscheidung für Auftrag {data.work_order.number} wurde übermittelt.
          </p>
        </main>
      </Wrapper>
    );
  }

  function setDecision(id: string, decision: ItemDecision) {
    setDecisions((current) => ({ ...current, [id]: decision }));
  }

  async function handleSubmit() {
    if (!data) {
      return;
    }

    const approvedItemIds = data.items
      .filter((item) => resolvedDecisions[item.id] === "approved")
      .map((item) => item.id);
    const declinedItemIds = data.items
      .filter((item) => resolvedDecisions[item.id] === "declined")
      .map((item) => item.id);

    await submit.mutateAsync({
      approvedItemIds,
      declinedItemIds,
      itemComments: comments,
    });
    setDone(true);
  }

  const decidedCount = data.items.filter((item) => resolvedDecisions[item.id] !== "pending").length;
  const approvedTotal = data.items
    .filter((item) => resolvedDecisions[item.id] === "approved")
    .reduce((sum, item) => sum + item.line_total_cents, 0);

  return (
    <Wrapper {...wrapperProps}>
      <main className="mx-auto min-h-screen max-w-lg px-4 py-8">
        <div className="space-y-6 rounded-2xl border border-slate-200 bg-white p-5">
          <div>
            <p className="text-xs uppercase tracking-wide text-slate-500">{data.company.name}</p>
            <h1 className="mt-1 text-xl font-semibold text-slate-900">Kostenvoranschlag</h1>
            <p className="mt-2 text-sm text-slate-600">
              {data.customer_name} · {data.vehicle?.model} ({data.vehicle?.plate})
            </p>
            <p className="mt-1 text-sm text-slate-500">Auftrag {data.work_order.number}</p>
          </div>

          {data.photos.length > 0 ? (
            <div className="space-y-2">
              <p className="text-sm font-medium text-slate-700">Fotos</p>
              <div className="grid grid-cols-2 gap-2">
                {data.photos.map((photo) => (
                  <a
                    key={photo.id}
                    href={photo.download_url}
                    target="_blank"
                    rel="noreferrer"
                    className="rounded-lg border border-slate-200 p-3 text-xs text-brand-700 hover:bg-slate-50"
                  >
                    {photo.caption ?? photo.kind}
                  </a>
                ))}
              </div>
            </div>
          ) : null}

          <div className="space-y-3">
            {data.items.map((item) => {
              const decision = resolvedDecisions[item.id] ?? "pending";

              return (
                <article key={item.id} className="rounded-xl border border-slate-200 p-3">
                  <div className="flex items-start justify-between gap-3">
                    <div>
                      <p className="font-medium text-slate-900">{item.title}</p>
                      {item.description ? (
                        <p className="mt-1 text-sm text-slate-500">{item.description}</p>
                      ) : null}
                      <p className="mt-1 text-sm text-slate-500">
                        {item.qty} {item.unit} · {formatEuro(item.line_total_cents)}
                      </p>
                    </div>
                    {item.type === "text" ? (
                      <span className="text-xs text-slate-500">Info</span>
                    ) : null}
                  </div>

                  {item.type !== "text" ? (
                    <>
                      <div className="mt-3 flex gap-2">
                        <button
                          type="button"
                          className={`rounded-lg px-3 py-1.5 text-xs font-medium ${
                            decision === "approved" ? "bg-green-600 text-white" : "bg-slate-100 text-slate-600"
                          }`}
                          onClick={() => setDecision(item.id, "approved")}
                        >
                          Freigeben
                        </button>
                        <button
                          type="button"
                          className={`rounded-lg px-3 py-1.5 text-xs font-medium ${
                            decision === "declined" ? "bg-red-600 text-white" : "bg-slate-100 text-slate-600"
                          }`}
                          onClick={() => setDecision(item.id, "declined")}
                        >
                          Ablehnen
                        </button>
                      </div>
                      {decision === "declined" ? (
                        <Input
                          className="mt-2"
                          placeholder="Optionaler Kommentar"
                          value={comments[item.id] ?? ""}
                          onChange={(event) =>
                            setComments((current) => ({ ...current, [item.id]: event.target.value }))
                          }
                        />
                      ) : null}
                    </>
                  ) : (
                    <label className="mt-3 flex items-center gap-2 text-sm">
                      <Checkbox
                        checked={decision === "approved"}
                        onChange={() =>
                          setDecision(item.id, decision === "approved" ? "pending" : "approved")
                        }
                      />
                      Gelesen
                    </label>
                  )}
                </article>
              );
            })}
          </div>

          <div className="flex items-center justify-between border-t border-slate-100 pt-4">
            <span className="text-sm text-slate-600">Summe freigegeben</span>
            <span className="text-lg font-semibold text-slate-900">{formatEuro(approvedTotal)}</span>
          </div>

          <Button
            className="w-full"
            disabled={decidedCount === 0 || submit.isPending}
            onClick={() => void handleSubmit()}
          >
            Entscheidung senden ({decidedCount}/{data.items.length})
          </Button>

          <p className="text-center text-xs text-slate-500">
            Fragen? {data.company.phone ?? "Rufen Sie unsere Werkstatt an."}
          </p>
        </div>
      </main>
    </Wrapper>
  );
}
