"use client";

import { useMemo, useState } from "react";
import {
  Alert,
  Badge,
  Button,
  DataTable,
  PageHeader,
  Select,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableRow,
} from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { TimeEntryCorrectionDialog } from "@/components/time/time-entry-correction-dialog";
import { useEmployees } from "@/lib/team/hooks";
import { clock, dayLabel, localTime } from "@/lib/hall/time";
import { timesheetExportUrl } from "@/lib/time/api";
import { useTimesheet } from "@/lib/time/hooks";
import {
  formatDurationMinutes,
  TIME_ENTRY_KIND_LABELS,
  type TimeEntry,
} from "@/lib/time/types";

function currentMonth(): string {
  const now = new Date();
  const month = String(now.getMonth() + 1).padStart(2, "0");

  return `${now.getFullYear()}-${month}`;
}

const monthLabel = (month: string) =>
  new Date(`${month}-15T12:00:00Z`).toLocaleDateString("de-DE", { month: "long", year: "numeric", timeZone: "UTC" });

function monthOptions(): string[] {
  const options: string[] = [];
  const now = new Date();

  for (let offset = 0; offset < 12; offset += 1) {
    const date = new Date(now.getFullYear(), now.getMonth() - offset, 1);
    const month = String(date.getMonth() + 1).padStart(2, "0");
    options.push(`${date.getFullYear()}-${month}`);
  }

  return options;
}

export function TimesheetPage() {
  const { data: employees = [] } = useEmployees();
  const [employeeId, setEmployeeId] = useState("");
  const [month, setMonth] = useState(currentMonth);
  const [correctEntry, setCorrectEntry] = useState<TimeEntry | null>(null);

  const resolvedEmployeeId = employeeId || employees[0]?.id || "";
  const { data: timesheet, isLoading, isError } = useTimesheet(resolvedEmployeeId, month);

  const selectedEmployee = useMemo(
    () => employees.find((employee) => employee.id === resolvedEmployeeId),
    [employees, resolvedEmployeeId],
  );

  return (
    <div className="space-y-6">
      <PageHeader
        title="Zeiterfassung"
        description="Monatsübersicht, ArbZG-Hinweise und CSV-Export für die Lohnabrechnung."
        actions={
          resolvedEmployeeId ? (
            <a
              href={timesheetExportUrl(resolvedEmployeeId, month)}
              className="inline-flex h-11 items-center justify-center rounded-xl border border-slate-400 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
            >
              CSV exportieren
            </a>
          ) : null
        }
        filters={
          <div className="flex flex-wrap gap-3">
            <Select
              aria-label="Mitarbeiter"
              className="min-w-[220px]"
              value={resolvedEmployeeId}
              onChange={(event) => setEmployeeId(event.target.value)}
            >
              {employees.map((employee) => (
                <option key={employee.id} value={employee.id}>
                  {employee.display_name}
                </option>
              ))}
            </Select>
            <Select
              aria-label="Monat"
              className="min-w-[160px]"
              value={month}
              onChange={(event) => setMonth(event.target.value)}
            >
              {monthOptions().map((option) => (
                <option key={option} value={option}>
                  {monthLabel(option)}
                </option>
              ))}
            </Select>
          </div>
        }
      />

      {timesheet?.warnings.length ? (
        <div className="space-y-2">
          {timesheet.warnings.map((warning) => (
            <Alert key={`${warning.date}-${warning.code}`} variant="warning" title={dayLabel(warning.date)}>
              {warning.message}
            </Alert>
          ))}
        </div>
      ) : null}

      {timesheet ? (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <Stat label="Soll (Monat)" value={formatDurationMinutes(timesheet.target_minutes)} />
          <Stat label="Anwesenheit" value={formatDurationMinutes(timesheet.totals.attendance)} />
          <Stat label="Davon Pause" value={formatDurationMinutes(timesheet.totals.break)} />
          <Stat label="Auf Aufträge gestempelt" value={formatDurationMinutes(timesheet.totals.work)} />
        </div>
      ) : null}

      <DataTable title={selectedEmployee ? `Stundenliste von ${selectedEmployee.display_name}` : "Stundenliste"}>
        <TableContainer>
          <Table>
            <TableHead>
              <TableRow>
                <TableHeaderCell>Datum</TableHeaderCell>
                <TableHeaderCell>Art</TableHeaderCell>
                <TableHeaderCell>Start</TableHeaderCell>
                <TableHeaderCell>Ende</TableHeaderCell>
                <TableHeaderCell>Dauer</TableHeaderCell>
                <TableHeaderCell>Auftrag</TableHeaderCell>
                <TableHeaderCell className="text-right">Aktion</TableHeaderCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {isLoading ? (
                <tr>
                  <td colSpan={7} className="px-5 py-8 text-sm text-slate-500">
                    Lade Zeiten…
                  </td>
                </tr>
              ) : isError ? (
                <tr>
                  <td colSpan={7} className="px-5 py-8 text-sm text-rose-600">
                    Zeiten konnten nicht geladen werden.
                  </td>
                </tr>
              ) : !timesheet?.entries.length ? (
                <tr>
                  <td colSpan={7} className="px-5 py-8 text-sm text-slate-500">
                    Keine Einträge in diesem Monat.
                  </td>
                </tr>
              ) : (
                timesheet.entries.map((entry) => (
                  <TableRow key={entry.id}>
                    <TableCell>{dayLabel(localTime(entry.started_at).day, "short")}</TableCell>
                    <TableCell>
                      <Badge variant="secondary">{TIME_ENTRY_KIND_LABELS[entry.kind]}</Badge>
                    </TableCell>
                    <TableCell className="tabular-nums text-[13px] text-slate-600">
                      {clock(localTime(entry.started_at).minute)}
                    </TableCell>
                    <TableCell className="tabular-nums text-[13px] text-slate-600">
                      {entry.ended_at ? clock(localTime(entry.ended_at).minute) : "läuft"}
                    </TableCell>
                    <TableCell className="font-medium tabular-nums text-slate-900">
                      {formatDurationMinutes(Math.round(entry.duration_seconds / 60))}
                    </TableCell>
                    <TableCell className="text-slate-600">{entry.work_order_number ?? "–"}</TableCell>
                    <TableCell className="text-right">
                      <Can permission="time.admin.view">
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => setCorrectEntry(entry)}
                        >
                          Korrigieren
                        </Button>
                      </Can>
                    </TableCell>
                  </TableRow>
                ))
              )}
            </TableBody>
          </Table>
        </TableContainer>
      </DataTable>

      <TimeEntryCorrectionDialog
        entry={correctEntry}
        onClose={() => setCorrectEntry(null)}
      />
    </div>
  );
}

function Stat({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl bg-white px-5 py-4">
      <p className="text-sm text-slate-500">{label}</p>
      <p className="mt-1 text-2xl font-extrabold tracking-tight tabular-nums text-slate-900">{value}</p>
    </div>
  );
}
