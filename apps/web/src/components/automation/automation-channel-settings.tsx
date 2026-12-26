"use client";

import { Button, Input } from "@werkstattos/ui";
import { useAutomationPolicy, useUpdateAutomationPolicy } from "@/lib/automation/hooks";

export function AutomationChannelSettings() {
  const { data, isLoading } = useAutomationPolicy();
  const update = useUpdateAutomationPolicy();

  if (isLoading || !data) {
    return <p className="text-sm text-slate-500">Kanaleinstellungen werden geladen…</p>;
  }

  return (
    <section className="rounded-xl bg-white p-5">
      <h2 className="text-lg font-extrabold tracking-tight text-slate-900">Kanäle & Limits</h2>
      <p className="mt-1 text-sm text-slate-600">
        Ruhezeiten, Wochenlimits und Fallback-Kanal für SMS/E-Mail-Automatisierung.
      </p>

      <form
        className="mt-4 space-y-4"
        onSubmit={async (event) => {
          event.preventDefault();
          const form = new FormData(event.currentTarget);

          await update.mutateAsync({
            quiet_hours: {
              enabled: form.get("quiet_enabled") === "on",
              start: String(form.get("quiet_start") ?? "20:00"),
              end: String(form.get("quiet_end") ?? "08:00"),
            },
            max_msgs_per_customer_per_week: Number(form.get("max_msgs") ?? 2),
            fallback_channel: (form.get("fallback_channel") as "email" | "sms") ?? "email",
            sms_enabled: form.get("sms_enabled") === "on",
          });
        }}
      >
        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" name="sms_enabled" defaultChecked={data.sms_enabled} />
          SMS-Kanal aktiv
        </label>

        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
          <label className="space-y-1 text-sm">
            <span className="font-medium text-slate-700">Ruhezeit von</span>
            <Input name="quiet_start" type="time" defaultValue={data.quiet_hours.start} />
          </label>
          <label className="space-y-1 text-sm">
            <span className="font-medium text-slate-700">Ruhezeit bis</span>
            <Input name="quiet_end" type="time" defaultValue={data.quiet_hours.end} />
          </label>
          <label className="flex items-end gap-2 pb-2 text-sm">
            <input
              type="checkbox"
              name="quiet_enabled"
              defaultChecked={data.quiet_hours.enabled}
            />
            Ruhezeiten aktiv
          </label>
        </div>

        <label className="block space-y-1 text-sm">
          <span className="font-medium text-slate-700">Max. Nachrichten pro Kunde / Woche</span>
          <Input
            name="max_msgs"
            type="number"
            min={1}
            max={20}
            defaultValue={data.max_msgs_per_customer_per_week}
          />
        </label>

        <label className="block space-y-1 text-sm">
          <span className="font-medium text-slate-700">Fallback-Kanal</span>
          <select
            name="fallback_channel"
            defaultValue={data.fallback_channel}
            className="h-10 w-full rounded-lg border border-slate-400 bg-white px-3"
          >
            <option value="email">E-Mail</option>
            <option value="sms">SMS</option>
          </select>
        </label>

        <Button type="submit" disabled={update.isPending}>
          {update.isPending ? "Speichern…" : "Einstellungen speichern"}
        </Button>
      </form>
    </section>
  );
}
