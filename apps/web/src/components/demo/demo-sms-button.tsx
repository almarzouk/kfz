"use client";

import { useMemo, useState } from "react";
import { useMutation, useQuery } from "@tanstack/react-query";
import { CalendarClock, CarFront, FileText, MessageSquareText } from "lucide-react";
import { Button, Dialog, cn } from "@werkstattos/ui";
import { DemoSmsPhone } from "@/components/demo/demo-sms-phone";
import { ApiClientError } from "@/lib/api";
import { fetchMessageTemplates } from "@/lib/automation/api";
import { useMe } from "@/lib/auth/hooks";
import { previewDemoSms, type DemoSms, type DemoSmsRequest } from "@/lib/demo/api";

const TEMPLATE_LABELS: Record<string, string> = {
  oil_reminder_7: "Ölservice-Erinnerung",
  hu_reminder_7: "HU-Erinnerung",
  battery_check: "Batteriecheck",
  no_show_followup: "Termin verpasst",
};

type Choice = {
  id: string;
  label: string;
  hint: string;
  icon: typeof CarFront;
  request: DemoSmsRequest;
};

type DemoSmsButtonProps =
  | { customerId: string; appointmentId?: never; className?: string }
  | { appointmentId: string; customerId?: never; className?: string };

/**
 * "Test-SMS senden" for the read-only demo login. Renders nothing for real
 * users. The SMS is rendered by the API from real templates and data, shown
 * in a phone preview, and never sent.
 */
export function DemoSmsButton(props: DemoSmsButtonProps) {
  const { data: me } = useMe();

  if (!me?.user.is_demo) {
    return null;
  }

  return <DemoSmsButtonInner {...props} />;
}

function DemoSmsButtonInner({ customerId, appointmentId, className }: DemoSmsButtonProps) {
  const [open, setOpen] = useState(false);
  const [selected, setSelected] = useState<string>(appointmentId ? "appointment" : "vehicle_ready");

  const templates = useQuery({
    queryKey: ["demo", "sms-templates"],
    queryFn: fetchMessageTemplates,
    enabled: open && Boolean(customerId),
    staleTime: 5 * 60_000,
  });

  const preview = useMutation<DemoSms, ApiClientError, DemoSmsRequest>({ mutationFn: previewDemoSms });

  const choices = useMemo<Choice[]>(() => {
    if (appointmentId) {
      return [
        {
          id: "appointment",
          label: "Terminerinnerung",
          hint: "Datum, Uhrzeit und Kennzeichen dieses Termins",
          icon: CalendarClock,
          request: { type: "appointment_reminder", appointment_id: appointmentId },
        },
      ];
    }

    const list: Choice[] = [
      {
        id: "vehicle_ready",
        label: "Fahrzeug abholbereit",
        hint: "Benachrichtigung, wenn der Auftrag fertig ist",
        icon: CarFront,
        request: { type: "vehicle_ready", customer_id: customerId },
      },
      {
        id: "appointment_reminder",
        label: "Terminerinnerung",
        hint: "Für den nächsten geplanten Termin",
        icon: CalendarClock,
        request: { type: "appointment_reminder", customer_id: customerId },
      },
    ];

    for (const template of templates.data ?? []) {
      if (template.channel !== "sms") {
        continue;
      }

      list.push({
        id: `template:${template.key}`,
        label: TEMPLATE_LABELS[template.key] ?? template.key,
        hint: "Vorlage aus den Automationen",
        icon: FileText,
        request: { type: "template", customer_id: customerId, template_key: template.key },
      });
    }

    return list;
  }, [appointmentId, customerId, templates.data]);

  const current = choices.find((choice) => choice.id === selected) ?? choices[0];

  const close = () => {
    setOpen(false);
    preview.reset();
  };

  const send = () => {
    if (current) {
      preview.mutate(current.request);
    }
  };

  const openDialog = () => {
    setOpen(true);

    // Appointment detail: only one possible SMS, so go straight to the preview.
    if (appointmentId && current) {
      preview.mutate(current.request);
    }
  };

  return (
    <>
      <Button variant="secondary" className={className} onClick={openDialog}>
        <MessageSquareText className="h-4 w-4" aria-hidden />
        Test-SMS senden
      </Button>

      <Dialog
        open={open}
        onClose={close}
        size="sm"
        title={preview.data ? "SMS-Vorschau" : "Test-SMS senden"}
        description={
          preview.data
            ? "So käme die Nachricht beim Kunden an."
            : "Wählen Sie eine Nachricht. Im Demo-Zugang wird nichts versendet."
        }
        footer={
          preview.data ? (
            <>
              {!appointmentId ? (
                <Button variant="outline" onClick={() => preview.reset()}>
                  Andere Nachricht
                </Button>
              ) : null}
              <Button onClick={close}>Schließen</Button>
            </>
          ) : (
            <>
              <Button variant="outline" onClick={close}>
                Abbrechen
              </Button>
              {!appointmentId ? (
                <Button onClick={send} loading={preview.isPending} disabled={!current || preview.isPending}>
                  Test-SMS senden
                </Button>
              ) : null}
            </>
          )
        }
      >
        {preview.data ? (
          <DemoSmsPhone sms={preview.data} />
        ) : (
          <div className="space-y-3">
            {!appointmentId ? (
              <div role="radiogroup" aria-label="Nachricht" className="space-y-2">
                {choices.map((choice) => {
                  const Icon = choice.icon;
                  const active = choice.id === current?.id;

                  return (
                    <button
                      key={choice.id}
                      type="button"
                      role="radio"
                      aria-checked={active}
                      onClick={() => {
                        setSelected(choice.id);
                        preview.reset();
                      }}
                      className={cn(
                        "flex w-full items-start gap-3 rounded-xl border px-4 py-3 text-left transition-colors",
                        active
                          ? "border-brand-400 bg-brand-50/60 ring-4 ring-brand-500/10"
                          : "border-slate-200 hover:bg-slate-50",
                      )}
                    >
                      <Icon className={cn("mt-0.5 h-4 w-4 shrink-0", active ? "text-brand-600" : "text-slate-400")} aria-hidden />
                      <span>
                        <span className="block text-sm font-medium text-slate-900">{choice.label}</span>
                        <span className="block text-[13px] text-slate-500">{choice.hint}</span>
                      </span>
                    </button>
                  );
                })}
                {templates.isLoading ? (
                  <p className="px-1 text-[13px] text-slate-400">Vorlagen werden geladen…</p>
                ) : null}
              </div>
            ) : preview.isPending ? (
              <p className="py-6 text-center text-sm text-slate-500">SMS wird erstellt…</p>
            ) : null}

            {preview.error ? (
              <p className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800">
                {Object.values(preview.error.errors ?? {})[0]?.[0] ??
                  (preview.error.message || "Die SMS konnte nicht erstellt werden.")}
              </p>
            ) : null}
          </div>
        )}
      </Dialog>
    </>
  );
}
