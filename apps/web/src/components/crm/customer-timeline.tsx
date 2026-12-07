"use client";

import { Badge } from "@werkstattos/ui";
import { useCustomerTimeline } from "@/lib/crm/hooks";
import type { TimelineItem } from "@/lib/crm/types";

function timelineBadge(item: TimelineItem) {
  if (item.type === "communication") {
    const status = String(item.meta.status ?? "queued");

    return (
      <Badge variant={status === "failed" ? "destructive" : status === "sent" ? "success" : "secondary"}>
        {status}
      </Badge>
    );
  }

  if (item.type === "note") {
    return <Badge variant="warning">Notiz</Badge>;
  }

  return <Badge variant="secondary">Audit</Badge>;
}

function formatWhen(value: string): string {
  return new Intl.DateTimeFormat("de-DE", {
    dateStyle: "medium",
    timeStyle: "short",
  }).format(new Date(value));
}

type CustomerTimelineProps = {
  customerId: string;
};

export function CustomerTimeline({ customerId }: CustomerTimelineProps) {
  const { data = [], isLoading } = useCustomerTimeline(customerId);

  if (isLoading) {
    return (
      <div className="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
        Timeline wird geladen…
      </div>
    );
  }

  return (
    <div className="rounded-xl border border-slate-200 bg-white">
      <div className="border-b border-slate-200 px-6 py-4">
        <h2 className="text-base font-semibold text-slate-900">Kommunikations-Timeline</h2>
        <p className="text-sm text-slate-600">
          Nachrichten, Notizen und relevante Änderungen in einem Verlauf.
        </p>
      </div>

      {data.length === 0 ? (
        <div className="px-6 py-10 text-sm text-slate-500">
          Noch keine Einträge vorhanden.
        </div>
      ) : (
        <ul className="divide-y divide-slate-100">
          {data.map((item) => (
            <li key={item.id} className="px-6 py-4">
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                  <p className="font-medium text-slate-900">{item.title}</p>
                  {item.summary ? (
                    <p className="mt-1 text-sm text-slate-600">{item.summary}</p>
                  ) : null}
                </div>
                {timelineBadge(item)}
              </div>
              <p className="mt-2 text-xs text-slate-500">{formatWhen(item.occurred_at)}</p>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
