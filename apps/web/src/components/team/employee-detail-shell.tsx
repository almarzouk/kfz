"use client";

import Link from "next/link";
import { useState } from "react";
import { Badge, Button, Input } from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { employeeBadgePdfUrl } from "@/lib/team/api";
import {
  useApproveAvailability,
  useCreateAvailability,
  useCreateQualification,
  useDeleteQualification,
  useEmployee,
  useSetEmployeePin,
  useUpdateEmployee,
} from "@/lib/team/hooks";
import {
  ABSENCE_KIND_OPTIONS,
  QUALIFICATION_PRESETS,
  type AvailabilityKind,
} from "@/lib/team/types";

type EmployeeDetailShellProps = {
  employeeId: string;
};

function expiryLabel(status?: string | null): string {
  if (status === "expired") return "Abgelaufen";
  if (status === "critical") return "Läuft bald ab";
  if (status === "warning") return "Prüfen";
  return "OK";
}

export function EmployeeDetailShell({ employeeId }: EmployeeDetailShellProps) {
  const { data: employee, isLoading, isError } = useEmployee(employeeId);
  const updateEmployee = useUpdateEmployee(employeeId);
  const setPin = useSetEmployeePin(employeeId);
  const createQualification = useCreateQualification(employeeId);
  const deleteQualification = useDeleteQualification(employeeId);
  const createAvailability = useCreateAvailability();
  const approveAvailability = useApproveAvailability();

  const [pinInput, setPinInput] = useState("");
  const [qualType, setQualType] = useState<string>(QUALIFICATION_PRESETS[0].type);
  const [qualLabel, setQualLabel] = useState<string>(QUALIFICATION_PRESETS[0].label);
  const [qualExpires, setQualExpires] = useState("");
  const [absenceKind, setAbsenceKind] = useState<AvailabilityKind>("vacation");
  const [absenceStart, setAbsenceStart] = useState("");
  const [absenceEnd, setAbsenceEnd] = useState("");
  const [absenceNote, setAbsenceNote] = useState("");

  if (isLoading) {
    return <p className="text-sm text-slate-500">Lade Profil…</p>;
  }

  if (isError || !employee) {
    return <p className="text-sm text-red-600">Mitarbeiter nicht gefunden.</p>;
  }

  return (
    <div className="space-y-6">
      <div>
        <Link href="/team" className="text-sm text-brand-700 hover:underline">
          ← Team
        </Link>
        <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 className="text-2xl font-semibold text-slate-900">{employee.display_name}</h1>
            <p className="text-sm text-slate-600">
              {employee.user_email ?? "Kein Benutzerkonto verknüpft"}
            </p>
          </div>
          <Badge variant={employee.active ? "secondary" : "outline"} shape="rounded">
            {employee.active ? "Aktiv" : "Inaktiv"}
          </Badge>
        </div>
      </div>

      <section className="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 md:grid-cols-2">
        <div>
          <h2 className="font-semibold text-slate-900">Stammdaten</h2>
          <dl className="mt-3 space-y-2 text-sm">
            <div>
              <dt className="text-slate-500">Wochenstunden</dt>
              <dd>{employee.weekly_hours ?? "—"}</dd>
            </div>
            <div>
              <dt className="text-slate-500">Eintritt</dt>
              <dd>{employee.employment_start ?? "—"}</dd>
            </div>
            <div>
              <dt className="text-slate-500">Farbe Plantafel</dt>
              <dd className="flex items-center gap-2">
                <span
                  className="inline-block h-4 w-4 rounded-full"
                  style={{ backgroundColor: employee.color ?? "#94a3b8" }}
                />
                {employee.color ?? "—"}
              </dd>
            </div>
          </dl>
        </div>

        <Can permission="employees.manage">
          <div className="space-y-4">
            <div>
              <h3 className="text-sm font-semibold text-slate-900">Kiosk-PIN</h3>
              <div className="mt-2 flex flex-wrap gap-2">
                <Input
                  className="min-h-11 max-w-[160px]"
                  inputMode="numeric"
                  placeholder="4–6 Ziffern"
                  value={pinInput}
                  onChange={(event) => setPinInput(event.target.value)}
                />
                <Button
                  className="min-h-11"
                  disabled={setPin.isPending}
                  onClick={() => void setPin.mutateAsync(pinInput)}
                >
                  PIN setzen
                </Button>
              </div>
              <p className="mt-1 text-xs text-slate-500">
                {employee.has_pin ? "PIN ist hinterlegt." : "Noch kein PIN gesetzt."}
              </p>
            </div>

            <div>
              <h3 className="text-sm font-semibold text-slate-900">Badge</h3>
              <a
                href={employeeBadgePdfUrl(employee.id)}
                target="_blank"
                rel="noreferrer"
                className="mt-2 inline-flex min-h-11 items-center justify-center rounded-lg border border-brand-600 bg-brand-600 px-4 text-sm font-medium text-white"
              >
                Badge PDF
              </a>
            </div>

            <Button
              variant="outline"
              className="min-h-11"
              disabled={updateEmployee.isPending}
              onClick={() =>
                void updateEmployee.mutateAsync({ active: !employee.active })
              }
            >
              {employee.active ? "Deaktivieren" : "Aktivieren"}
            </Button>
          </div>
        </Can>
      </section>

      <section className="rounded-xl border border-slate-200 bg-white p-4">
        <h2 className="font-semibold text-slate-900">Qualifikationen</h2>
        <div className="mt-3 space-y-2">
          {(employee.qualifications ?? []).length === 0 ? (
            <p className="text-sm text-slate-500">Noch keine Qualifikationen erfasst.</p>
          ) : (
            employee.qualifications?.map((qualification) => (
              <div
                key={qualification.id}
                className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-100 px-3 py-2"
              >
                <div>
                  <p className="font-medium text-slate-900">{qualification.label}</p>
                  <p className="text-xs text-slate-500">
                    {qualification.expires_at
                      ? `Gültig bis ${qualification.expires_at}`
                      : "Ohne Ablaufdatum"}
                  </p>
                </div>
                <div className="flex items-center gap-2">
                  <Badge
                    variant={
                      qualification.expiry_status === "critical" ||
                      qualification.expiry_status === "expired"
                        ? "warning"
                        : "secondary"
                    }
                    shape="rounded"
                  >
                    {expiryLabel(qualification.expiry_status)}
                  </Badge>
                  <Can permission="employees.manage">
                    <Button
                      variant="outline"
                      size="sm"
                      onClick={() => void deleteQualification.mutateAsync(qualification.id)}
                    >
                      Entfernen
                    </Button>
                  </Can>
                </div>
              </div>
            ))
          )}
        </div>

        <Can permission="employees.manage">
          <div className="mt-4 grid gap-2 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-4">
            <select
              className="min-h-11 rounded-lg border border-slate-200 px-3 text-sm"
              value={qualType}
              onChange={(event) => {
                const preset = QUALIFICATION_PRESETS.find((item) => item.type === event.target.value);
                setQualType(event.target.value);
                setQualLabel(preset?.label ?? "");
              }}
            >
              {QUALIFICATION_PRESETS.map((preset) => (
                <option key={preset.type} value={preset.type}>
                  {preset.label}
                </option>
              ))}
            </select>
            <Input
              className="min-h-11"
              value={qualLabel}
              onChange={(event) => setQualLabel(event.target.value)}
            />
            <Input
              className="min-h-11"
              type="date"
              value={qualExpires}
              onChange={(event) => setQualExpires(event.target.value)}
            />
            <Button
              className="min-h-11"
              disabled={createQualification.isPending}
              onClick={() =>
                void createQualification.mutateAsync({
                  type: qualType,
                  label: qualLabel,
                  expires_at: qualExpires || null,
                })
              }
            >
              Qualifikation hinzufügen
            </Button>
          </div>
        </Can>
      </section>

      <section className="rounded-xl border border-slate-200 bg-white p-4">
        <h2 className="font-semibold text-slate-900">Abwesenheiten</h2>
        <div className="mt-3 space-y-2">
          {(employee.availabilities ?? []).length === 0 ? (
            <p className="text-sm text-slate-500">Keine Abwesenheiten erfasst.</p>
          ) : (
            employee.availabilities?.map((availability) => (
              <div
                key={availability.id}
                className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-100 px-3 py-2"
              >
                <div>
                  <p className="font-medium text-slate-900">{availability.kind_label}</p>
                  <p className="text-xs text-slate-500">
                    {availability.starts_on} – {availability.ends_on}
                    {availability.note ? ` · ${availability.note}` : ""}
                  </p>
                </div>
                <div className="flex items-center gap-2">
                  <Badge variant={availability.is_approved ? "secondary" : "warning"} shape="rounded">
                    {availability.is_approved ? "Genehmigt" : "Offen"}
                  </Badge>
                  <Can permission="employees.manage">
                    {!availability.is_approved ? (
                      <Button
                        size="sm"
                        disabled={approveAvailability.isPending}
                        onClick={() => void approveAvailability.mutateAsync(availability.id)}
                      >
                        Genehmigen
                      </Button>
                    ) : null}
                  </Can>
                </div>
              </div>
            ))
          )}
        </div>

        <Can permission="employees.manage">
          <div className="mt-4 grid gap-2 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-5">
            <select
              className="min-h-11 rounded-lg border border-slate-200 px-3 text-sm"
              value={absenceKind}
              onChange={(event) => setAbsenceKind(event.target.value as AvailabilityKind)}
            >
              {ABSENCE_KIND_OPTIONS.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
            <Input
              className="min-h-11"
              type="date"
              value={absenceStart}
              onChange={(event) => setAbsenceStart(event.target.value)}
            />
            <Input
              className="min-h-11"
              type="date"
              value={absenceEnd}
              onChange={(event) => setAbsenceEnd(event.target.value)}
            />
            <Input
              className="min-h-11"
              placeholder="Notiz"
              value={absenceNote}
              onChange={(event) => setAbsenceNote(event.target.value)}
            />
            <Button
              className="min-h-11"
              disabled={createAvailability.isPending || !absenceStart || !absenceEnd}
              onClick={() =>
                void createAvailability.mutateAsync({
                  employee_id: employee.id,
                  kind: absenceKind,
                  starts_on: absenceStart,
                  ends_on: absenceEnd,
                  note: absenceNote || undefined,
                })
              }
            >
              Abwesenheit erfassen
            </Button>
          </div>
        </Can>
      </section>
    </div>
  );
}
