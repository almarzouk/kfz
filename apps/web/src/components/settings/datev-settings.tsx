"use client";

import { useState } from "react";
import Link from "next/link";
import { Button, Input } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { useDatevSettings, useUpdateDatevSettings } from "@/lib/datev/hooks";
import type { DatevAccountMapping, DatevSettings } from "@/lib/datev/api";

const ACCOUNT_FIELDS: Array<{ key: keyof DatevAccountMapping; label: string; hint?: string }> = [
  { key: "revenue_19", label: "Erlöse 19 % USt", hint: "Standard: 8400" },
  { key: "revenue_7", label: "Erlöse 7 % USt", hint: "Standard: 8300" },
  { key: "revenue_0", label: "Erlöse steuerfrei", hint: "Standard: 8100" },
  { key: "debitor_default", label: "Debitoren (Standard)", hint: "Standard: 10000" },
  { key: "bank", label: "Bank", hint: "Standard: 1200" },
  { key: "cash", label: "Kasse", hint: "Standard: 1000" },
];

export function DatevSettingsForm() {
  const { data, isLoading } = useDatevSettings();
  const updateSettings = useUpdateDatevSettings();
  const [form, setForm] = useState<Pick<DatevSettings, "berater_nr" | "mandant_nr" | "accounts"> | null>(
    null,
  );
  const [saved, setSaved] = useState(false);

  // Load the fetched settings into the form whenever new data arrives.
  const [syncedData, setSyncedData] = useState<typeof data>(undefined);
  if (data && data !== syncedData) {
    setSyncedData(data);
    setForm({
      berater_nr: data.berater_nr,
      mandant_nr: data.mandant_nr,
      accounts: { ...data.accounts },
    });
  }

  if (isLoading || !form) {
    return <p className="text-sm text-slate-500">DATEV-Einstellungen werden geladen…</p>;
  }

  function updateAccount(key: keyof DatevAccountMapping, value: string) {
    setForm((current) =>
      current
        ? {
            ...current,
            accounts: { ...current.accounts, [key]: value },
          }
        : current,
    );
    setSaved(false);
  }

  async function handleSave() {
    if (!form) {
      return;
    }

    await updateSettings.mutateAsync(form);
    setSaved(true);
  }

  const lockedCount = Object.keys(data?.locked_periods ?? {}).length;

  return (
    <Can permission="settings.manage" fallback={<p className="text-sm text-slate-600">Keine Berechtigung.</p>}>
      <div className="space-y-6">
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <label className="space-y-1 text-sm">
            <span className="font-medium text-slate-700">Beraternummer</span>
            <Input
              value={form.berater_nr}
              onChange={(event) => {
                setForm({ ...form, berater_nr: event.target.value });
                setSaved(false);
              }}
              placeholder="z. B. 1001"
            />
          </label>
          <label className="space-y-1 text-sm">
            <span className="font-medium text-slate-700">Mandantennummer</span>
            <Input
              value={form.mandant_nr}
              onChange={(event) => {
                setForm({ ...form, mandant_nr: event.target.value });
                setSaved(false);
              }}
              placeholder="z. B. 2002"
            />
          </label>
        </div>

        <div>
          <h2 className="text-sm font-semibold text-slate-900">Kontenrahmen (SKR03/04)</h2>
          <p className="mt-1 text-sm text-slate-600">
            Diese Kontonummern werden im DATEV-Buchungsstapel (EXTF) für Rechnungen und Zahlungen verwendet.
          </p>
          <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            {ACCOUNT_FIELDS.map((field) => (
              <label key={field.key} className="space-y-1 text-sm">
                <span className="font-medium text-slate-700">{field.label}</span>
                <Input
                  inputMode="numeric"
                  pattern="\d*"
                  value={form.accounts[field.key]}
                  onChange={(event) => updateAccount(field.key, event.target.value)}
                />
                {field.hint ? <span className="text-[13px] text-slate-500">{field.hint}</span> : null}
              </label>
            ))}
          </div>
        </div>

        {lockedCount > 0 ? (
          <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {lockedCount} Monat{lockedCount === 1 ? "" : "e"} bereits exportiert und gesperrt.
          </div>
        ) : null}

        <div className="flex flex-wrap items-center gap-3">
          <Button type="button" onClick={handleSave} disabled={updateSettings.isPending}>
            {updateSettings.isPending ? "Speichern…" : "Speichern"}
          </Button>
          {saved ? <span className="text-sm text-emerald-700">Gespeichert.</span> : null}
          <Link
            href="/berichte/datev"
            className="text-sm font-medium text-brand-700 hover:underline"
          >
            Zum DATEV-Export
          </Link>
        </div>
      </div>
    </Can>
  );
}
