"use client";

import { Button, Dialog } from "@werkstattos/ui";
import type { AutomationDryRunResult } from "@/lib/automation/types";
import type { AutomationRuleFormValues } from "@/lib/automation/rule-schema";

type DryRunPreviewModalProps = {
  open: boolean;
  onClose: () => void;
  preview: AutomationDryRunResult | null;
  isLoading: boolean;
  onConfirm: () => void;
  confirmLabel?: string;
  isConfirming?: boolean;
};

export function DryRunPreviewModal({
  open,
  onClose,
  preview,
  isLoading,
  onConfirm,
  confirmLabel = "Aktivieren",
  isConfirming = false,
}: DryRunPreviewModalProps) {
  return (
    <Dialog
      open={open}
      onClose={onClose}
      title="Vorschau vor Aktivierung"
      description="Prüfen Sie die Auswirkungen, bevor die Regel live geht."
      size="lg"
      footer={
        <>
          <Button variant="outline" onClick={onClose}>
            Abbrechen
          </Button>
          <Button
            onClick={onConfirm}
            disabled={isLoading || !preview || isConfirming}
          >
            {isConfirming ? "Wird aktiviert…" : confirmLabel}
          </Button>
        </>
      }
    >
      {isLoading ? (
        <p className="text-sm text-slate-500">Berechne Vorschau…</p>
      ) : preview ? (
        <div className="space-y-5">
          <p className="text-sm text-slate-700">
            Würde{" "}
            <span className="font-semibold text-slate-900">{preview.affected_count}</span>{" "}
            Fahrzeuge in den nächsten {preview.horizon_days} Tagen betreffen.
          </p>

          {preview.samples.length > 0 && (
            <div>
              <h3 className="text-xs font-medium uppercase tracking-wide text-slate-500">
                Beispiele
              </h3>
              <ul className="mt-2 space-y-2">
                {preview.samples.slice(0, 5).map((sample) => (
                  <li
                    key={sample.subject_id}
                    className="rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-sm"
                  >
                    <span className="font-medium text-slate-900">{sample.vehicle_plate}</span>
                    <span className="text-slate-500"> · {sample.customer_name}</span>
                    <span className="text-slate-500"> · fällig {sample.due_date}</span>
                  </li>
                ))}
              </ul>
            </div>
          )}

          {preview.sample_message && (
            <div>
              <h3 className="text-xs font-medium uppercase tracking-wide text-slate-500">
                Beispielnachricht ({preview.sample_message.channel})
              </h3>
              <div className="mt-2 rounded-lg border border-slate-200 bg-white p-4 text-sm">
                {preview.sample_message.subject ? (
                  <p className="font-medium text-slate-900">{preview.sample_message.subject}</p>
                ) : null}
                <pre className="mt-2 whitespace-pre-wrap font-sans text-slate-700">
                  {preview.sample_message.body}
                </pre>
              </div>
            </div>
          )}
        </div>
      ) : (
        <p className="text-sm text-slate-500">Keine Vorschaudaten verfügbar.</p>
      )}
    </Dialog>
  );
}

export function buildDryRunPayload(
  values: AutomationRuleFormValues | undefined,
  ruleId?: string,
): Partial<AutomationRuleFormValues> & { rule_id?: string; horizon_days: number } {
  return ruleId
    ? { rule_id: ruleId, horizon_days: 30 }
    : { ...(values as AutomationRuleFormValues), horizon_days: 30 };
}
