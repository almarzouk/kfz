"use client";

import Link from "next/link";
import { Fragment, useState } from "react";
import { ChevronDown } from "lucide-react";
import {
  Badge,
  cn,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableRow,
} from "@werkstattos/ui";
import { formatDateTime } from "@/lib/format";
import { actionLabel, actorTypeLabels } from "@/lib/labels";
import type { AuditEntry } from "@/lib/types";

function actorBadgeVariant(type: string) {
  if (type === "platform_admin") return "default" as const;
  if (type === "user") return "secondary" as const;

  return "outline" as const;
}

function ChangesView({ changes }: { changes: AuditEntry["changes"] }) {
  if (!changes || (!changes.before && !changes.after)) {
    return <p className="text-xs text-slate-400">Keine Detaildaten.</p>;
  }

  return (
    <div className="grid gap-3 md:grid-cols-2">
      {(["before", "after"] as const).map((key) => (
        <div key={key}>
          <p className="mb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            {key === "before" ? "Vorher" : "Nachher"}
          </p>
          <pre className="max-h-56 overflow-auto rounded-lg border border-slate-200 bg-white p-3 text-xs leading-relaxed whitespace-pre-wrap text-slate-700">
            {JSON.stringify(changes[key] ?? {}, null, 2)}
          </pre>
        </div>
      ))}
    </div>
  );
}

export function AuditTable({ entries, showWorkshop = true }: { entries: AuditEntry[]; showWorkshop?: boolean }) {
  const [expanded, setExpanded] = useState<string | null>(null);
  const columns = showWorkshop ? 6 : 5;

  return (
    <TableContainer>
      <Table>
        <TableHead>
          <tr>
            <TableHeaderCell>Zeitpunkt</TableHeaderCell>
            <TableHeaderCell>Aktion</TableHeaderCell>
            <TableHeaderCell>Akteur</TableHeaderCell>
            {showWorkshop ? <TableHeaderCell>Werkstatt</TableHeaderCell> : null}
            <TableHeaderCell>Objekt</TableHeaderCell>
            <TableHeaderCell className="w-10">
              <span className="sr-only">Details</span>
            </TableHeaderCell>
          </tr>
        </TableHead>
        <TableBody>
          {entries.map((entry) => {
            const open = expanded === entry.id;

            return (
              <Fragment key={entry.id}>
                <TableRow className="cursor-pointer" onClick={() => setExpanded(open ? null : entry.id)}>
                  <TableCell className="py-3 tabular-nums text-slate-500">{formatDateTime(entry.created_at)}</TableCell>
                  <TableCell className="py-3">
                    <span className="font-medium text-slate-900">{actionLabel(entry.action)}</span>
                    {actionLabel(entry.action) !== entry.action ? (
                      <span className="ml-2 font-mono text-[11px] text-slate-400">{entry.action}</span>
                    ) : null}
                  </TableCell>
                  <TableCell className="py-3">
                    <div className="flex items-center gap-2">
                      <Badge variant={actorBadgeVariant(entry.actor_type)} shape="rounded">
                        {actorTypeLabels[entry.actor_type] ?? entry.actor_type}
                      </Badge>
                      {entry.actor_name ? <span className="text-slate-600">{entry.actor_name}</span> : null}
                    </div>
                  </TableCell>
                  {showWorkshop ? (
                    <TableCell className="py-3">
                      {entry.company_id ? (
                        <Link
                          href={`/werkstaetten/${entry.company_id}`}
                          onClick={(event) => event.stopPropagation()}
                          className="text-slate-700 hover:text-brand-700 hover:underline"
                        >
                          {entry.company_name ?? "Werkstatt"}
                        </Link>
                      ) : (
                        <span className="text-slate-400">Plattform</span>
                      )}
                    </TableCell>
                  ) : null}
                  <TableCell className="py-3 text-slate-500">{entry.subject_type ?? "–"}</TableCell>
                  <TableCell className="py-3">
                    <button
                      type="button"
                      aria-expanded={open}
                      aria-label={open ? "Details ausblenden" : "Details anzeigen"}
                      className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                    >
                      <ChevronDown className={cn("h-4 w-4 transition-transform", open && "rotate-180")} aria-hidden />
                    </button>
                  </TableCell>
                </TableRow>
                {open ? (
                  <tr className="bg-slate-50">
                    <td colSpan={columns} className="px-4 py-4">
                      <ChangesView changes={entry.changes} />
                      {entry.ip ? <p className="mt-2 text-xs text-slate-400">IP: {entry.ip}</p> : null}
                    </td>
                  </tr>
                ) : null}
              </Fragment>
            );
          })}
        </TableBody>
      </Table>
    </TableContainer>
  );
}
