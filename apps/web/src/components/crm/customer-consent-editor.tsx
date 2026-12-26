"use client";

import { useMemo, useState } from "react";
import { Badge, Button, Input } from "@werkstattos/ui";
import { useCustomerConsents, useRecordConsent } from "@/lib/crm/hooks";
import type { ConsentChannel } from "@/lib/crm/types";

const CHANNELS: Array<{ key: ConsentChannel; label: string }> = [
  { key: "email_marketing", label: "E-Mail Marketing" },
  { key: "sms", label: "SMS" },
  { key: "whatsapp", label: "WhatsApp" },
  { key: "phone", label: "Telefon" },
];

const SOURCES = [
  { value: "manual", label: "Manuell" },
  { value: "verbal_confirmed", label: "Mündlich bestätigt" },
  { value: "portal", label: "Kundenportal" },
  { value: "import", label: "Import" },
];

type CustomerConsentEditorProps = {
  customerId: string;
};

export function CustomerConsentEditor({ customerId }: CustomerConsentEditorProps) {
  const { data, isLoading } = useCustomerConsents(customerId);
  const recordConsent = useRecordConsent(customerId);
  const [channel, setChannel] = useState<ConsentChannel>("email_marketing");
  const [granted, setGranted] = useState(true);
  const [source, setSource] = useState("manual");
  const [proof, setProof] = useState("");

  const latest = data?.latest;

  const currentSnapshot = useMemo(
    () => latest?.[channel],
    [latest, channel],
  );

  if (isLoading || !latest) {
    return (
      <div className="rounded-xl bg-white p-6 text-sm text-slate-500">
        Einwilligungen werden geladen…
      </div>
    );
  }

  return (
    <div className="rounded-xl bg-white p-6">
      <div className="mb-4">
        <h2 className="text-lg font-extrabold tracking-tight text-slate-900">Einwilligungen</h2>
        <p className="text-sm text-slate-600">
          Pro Kanal gilt immer der neueste Eintrag. Änderungen werden protokolliert.
        </p>
      </div>

      <div className="mb-5 grid grid-cols-1 gap-2 sm:grid-cols-2">
        {CHANNELS.map((item) => (
          <div
            key={item.key}
            className="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm"
          >
            <span className="font-medium text-slate-700">{item.label}</span>
            <Badge variant={latest[item.key].granted ? "success" : "secondary"}>
              {latest[item.key].granted ? "Erteilt" : "Nicht erteilt"}
            </Badge>
          </div>
        ))}
      </div>

      <form
        className="space-y-4 border-t border-slate-200 pt-4"
        onSubmit={async (event) => {
          event.preventDefault();
          await recordConsent.mutateAsync({
            channel,
            granted,
            source,
            proof: proof || undefined,
          });
          setProof("");
        }}
      >
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <label className="space-y-1 text-sm">
            <span className="font-medium text-slate-700">Kanal</span>
            <select
              className="h-10 w-full rounded-lg border border-slate-400 bg-white px-3 text-sm"
              value={channel}
              onChange={(event) => setChannel(event.target.value as ConsentChannel)}
            >
              {CHANNELS.map((item) => (
                <option key={item.key} value={item.key}>
                  {item.label}
                </option>
              ))}
            </select>
          </label>

          <label className="space-y-1 text-sm">
            <span className="font-medium text-slate-700">Quelle</span>
            <select
              className="h-10 w-full rounded-lg border border-slate-400 bg-white px-3 text-sm"
              value={source}
              onChange={(event) => setSource(event.target.value)}
            >
              {SOURCES.map((item) => (
                <option key={item.value} value={item.value}>
                  {item.label}
                </option>
              ))}
            </select>
          </label>
        </div>

        <div className="flex gap-2">
          <button
            type="button"
            onClick={() => setGranted(true)}
            className={`rounded-lg px-3 py-1.5 text-[13px] font-medium ${
              granted ? "bg-brand-500 text-slate-900" : "bg-slate-100 text-slate-600"
            }`}
          >
            Erteilen
          </button>
          <button
            type="button"
            onClick={() => setGranted(false)}
            className={`rounded-lg px-3 py-1.5 text-[13px] font-medium ${
              !granted ? "bg-brand-500 text-slate-900" : "bg-slate-100 text-slate-600"
            }`}
          >
            Widerrufen
          </button>
        </div>

        <label className="block space-y-1 text-sm">
          <span className="font-medium text-slate-700">Nachweis / Notiz</span>
          <Input
            value={proof}
            onChange={(event) => setProof(event.target.value)}
            placeholder="z. B. mündliche Bestätigung am 15.07.2026"
          />
        </label>

        {currentSnapshot?.proof ? (
          <p className="text-[13px] text-slate-500">
            Aktueller Nachweis: {currentSnapshot.proof}
          </p>
        ) : null}

        {recordConsent.error ? (
          <p className="text-sm text-red-600">{recordConsent.error.message}</p>
        ) : null}

        <Button type="submit" disabled={recordConsent.isPending}>
          {recordConsent.isPending ? "Speichern…" : "Einwilligung speichern"}
        </Button>
      </form>
    </div>
  );
}
