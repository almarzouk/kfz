"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import {
  Badge,
  Button,
  Select,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TablePagination,
  TableRow,
} from "@werkstattos/ui";
import { useAutomationLedger, useAutomationRecipes } from "@/lib/automation/hooks";
import type { AutomationLedgerEntry } from "@/lib/automation/types";

const STATUS_LABELS: Record<string, string> = {
  planned: "Geplant",
  processing: "In Bearbeitung",
  sent: "Gesendet",
  skipped: "Übersprungen",
  failed: "Fehlgeschlagen",
  cancelled: "Abgebrochen",
};

const STATUS_VARIANTS: Record<string, "default" | "success" | "warning" | "destructive" | "secondary" | "outline"> = {
  planned: "outline",
  sent: "success",
  skipped: "warning",
  failed: "destructive",
  cancelled: "secondary",
};

const REASON_LABELS: Record<string, string> = {
  no_consent: "Keine Einwilligung",
  rate_cap: "Rate-Limit",
  usage_cap: "Plan-Limit",
  goal_met: "Ziel erreicht",
  rule_deactivated: "Regel deaktiviert",
  template_missing_or_send_failed: "Vorlage/Versand fehlgeschlagen",
  task_materialized: "Aufgabe erstellt",
  unsupported_action: "Nicht unterstützt",
};

function LedgerRow({ entry }: { entry: AutomationLedgerEntry }) {
  const [expanded, setExpanded] = useState(false);

  return (
    <>
      <TableRow className="cursor-pointer hover:bg-slate-50" onClick={() => setExpanded((open) => !open)}>
        <TableCell>
          {entry.planned_at
            ? new Date(entry.planned_at).toLocaleString("de-DE")
            : "—"}
        </TableCell>
        <TableCell>{entry.rule?.name ?? "—"}</TableCell>
        <TableCell>
          {entry.customer?.name ?? "—"}
          {entry.vehicle?.plate ? (
            <span className="text-slate-500"> · {entry.vehicle.plate}</span>
          ) : null}
        </TableCell>
        <TableCell>
          <Badge variant={STATUS_VARIANTS[entry.status] ?? "outline"}>
            {STATUS_LABELS[entry.status] ?? entry.status}
          </Badge>
        </TableCell>
        <TableCell>
          {entry.status_reason ? (
            <Badge variant="outline">{REASON_LABELS[entry.status_reason] ?? entry.status_reason}</Badge>
          ) : (
            "—"
          )}
        </TableCell>
      </TableRow>
      {expanded && entry.rendered_message ? (
        <TableRow>
          <TableCell colSpan={5}>
            <div className="rounded-lg border border-slate-100 bg-slate-50 p-4 text-sm">
              {entry.rendered_message.subject ? (
                <p className="font-medium text-slate-900">{entry.rendered_message.subject}</p>
              ) : null}
              <pre className="mt-2 whitespace-pre-wrap font-sans text-slate-700">
                {entry.rendered_message.body}
              </pre>
            </div>
          </TableCell>
        </TableRow>
      ) : null}
    </>
  );
}

export function AutomationLedgerScreen() {
  const [status, setStatus] = useState("");
  const [ruleId, setRuleId] = useState("");
  const [page, setPage] = useState(1);

  const recipes = useAutomationRecipes();
  const ledger = useAutomationLedger({
    status: status || undefined,
    rule_id: ruleId || undefined,
    page,
  });

  const ruleOptions = useMemo(() => recipes.data ?? [], [recipes.data]);

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-semibold text-slate-900">Protokoll</h2>
          <p className="text-sm text-slate-600">
            Alle geplanten, gesendeten und übersprungenen Automationsschritte — inklusive Grund.
          </p>
        </div>
        <Link
          href="/automationen"
          className="text-sm text-brand-600 hover:underline"
        >
          ← Automationen
        </Link>
      </div>

      <div className="flex flex-wrap gap-3">
        <Select
          className="min-w-44"
          value={status}
          onChange={(event) => {
            setStatus(event.target.value);
            setPage(1);
          }}
        >
          <option value="">Alle Status</option>
          {Object.entries(STATUS_LABELS).map(([value, label]) => (
            <option key={value} value={value}>
              {label}
            </option>
          ))}
        </Select>
        <Select
          className="min-w-52"
          value={ruleId}
          onChange={(event) => {
            setRuleId(event.target.value);
            setPage(1);
          }}
        >
          <option value="">Alle Regeln</option>
          {ruleOptions.map((rule) => (
            <option key={rule.id} value={rule.id}>
              {rule.name}
            </option>
          ))}
        </Select>
        {(status || ruleId) && (
          <Button
            variant="outline"
            onClick={() => {
              setStatus("");
              setRuleId("");
              setPage(1);
            }}
          >
            Filter zurücksetzen
          </Button>
        )}
      </div>

      {ledger.isLoading ? (
        <p className="text-sm text-slate-500">Lade Protokoll…</p>
      ) : ledger.isError ? (
        <p className="text-sm text-red-600">Protokoll konnte nicht geladen werden.</p>
      ) : (
        <>
          <TableContainer>
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Geplant / Ausgeführt</TableHeaderCell>
                  <TableHeaderCell>Regel</TableHeaderCell>
                  <TableHeaderCell>Kunde / Fahrzeug</TableHeaderCell>
                  <TableHeaderCell>Status</TableHeaderCell>
                  <TableHeaderCell>Grund</TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {(ledger.data?.data ?? []).length === 0 ? (
                  <TableRow>
                    <TableCell colSpan={5} className="text-center text-slate-500">
                      Keine Einträge für die gewählten Filter.
                    </TableCell>
                  </TableRow>
                ) : (
                  ledger.data?.data.map((entry) => <LedgerRow key={entry.id} entry={entry} />)
                )}
              </TableBody>
            </Table>
          </TableContainer>
          {ledger.data?.meta ? (
            <TablePagination
              page={ledger.data.meta.current_page}
              perPage={ledger.data.meta.per_page}
              total={ledger.data.meta.total}
              onPageChange={setPage}
            />
          ) : null}
        </>
      )}
    </div>
  );
}
