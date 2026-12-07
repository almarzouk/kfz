"use client";

import { useSearchParams } from "next/navigation";
import { Suspense, useState } from "react";
import { ScrollText, X } from "lucide-react";
import { Button, DataTable, Input, PageHeader, Select, TablePagination } from "@werkstattos/ui";
import { AuditTable } from "@/components/audit-table";
import { ErrorState, RefetchBar, TableEmpty, TableSkeleton } from "@/components/states";
import { qs } from "@/lib/api";
import { formatNumber } from "@/lib/format";
import { actionLabel, actorTypeLabels } from "@/lib/labels";
import type { AuditEntry, AuditFilters, PageMeta } from "@/lib/types";
import { useApi } from "@/lib/use-api";

function AuditLog() {
  const searchParams = useSearchParams();
  const [companyId, setCompanyId] = useState(searchParams.get("company_id") ?? "");
  const [action, setAction] = useState("");
  const [actorType, setActorType] = useState("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(50);

  const { data: filters } = useApi<AuditFilters>("/admin/audit-logs/filters");
  const { data, meta, error, loading, reload } = useApi<AuditEntry[], PageMeta>(
    `/admin/audit-logs${qs({ company_id: companyId, action, actor_type: actorType, from, to, page, per_page: perPage })}`,
  );

  const hasFilters = Boolean(companyId || action || actorType || from || to);

  function reset<T>(setter: (value: T) => void) {
    return (value: T) => {
      setter(value);
      setPage(1);
    };
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Audit-Log"
        description={
          meta ? `${formatNumber(meta.total)} Einträge plattformweit` : "Plattformweites Protokoll aller Änderungen"
        }
      />

      {error && !data ? (
        <ErrorState error={error} onRetry={reload} />
      ) : (
        <DataTable
          filters={
            <>
              <div className="w-full sm:w-56">
                <Select aria-label="Werkstatt filtern" className="h-10 px-3.5" value={companyId} onChange={(event) => reset(setCompanyId)(event.target.value)}>
                  <option value="">Alle Werkstätten</option>
                  {filters?.workshops.map((workshop) => (
                    <option key={workshop.id} value={workshop.id}>
                      {workshop.name}
                    </option>
                  ))}
                </Select>
              </div>
              <div className="w-full sm:w-64">
                <Select aria-label="Aktion filtern" className="h-10 px-3.5" value={action} onChange={(event) => reset(setAction)(event.target.value)}>
                  <option value="">Alle Aktionen</option>
                  <option value="platform.">Alle Plattform-Admin-Aktionen</option>
                  {filters?.actions.map((item) => (
                    <option key={item} value={item}>
                      {actionLabel(item) !== item ? `${actionLabel(item)} (${item})` : item}
                    </option>
                  ))}
                </Select>
              </div>
              <div className="w-full sm:w-48">
                <Select aria-label="Akteur filtern" className="h-10 px-3.5" value={actorType} onChange={(event) => reset(setActorType)(event.target.value)}>
                  <option value="">Alle Akteure</option>
                  {filters?.actor_types.map((item) => (
                    <option key={item} value={item}>
                      {actorTypeLabels[item] ?? item}
                    </option>
                  ))}
                </Select>
              </div>
              <label className="flex items-center gap-2 text-sm text-slate-500">
                Von
                <Input type="date" className="h-10 w-40 px-3" value={from} max={to || undefined} onChange={(event) => reset(setFrom)(event.target.value)} />
              </label>
              <label className="flex items-center gap-2 text-sm text-slate-500">
                Bis
                <Input type="date" className="h-10 w-40 px-3" value={to} min={from || undefined} onChange={(event) => reset(setTo)(event.target.value)} />
              </label>
              {hasFilters ? (
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => {
                    setCompanyId("");
                    setAction("");
                    setActorType("");
                    setFrom("");
                    setTo("");
                    setPage(1);
                  }}
                >
                  <X className="h-4 w-4" aria-hidden />
                  Filter zurücksetzen
                </Button>
              ) : null}
            </>
          }
          footer={
            meta && meta.total > 0 ? (
              <TablePagination
                page={meta.current_page}
                perPage={meta.per_page}
                total={meta.total}
                perPageOptions={[25, 50, 100]}
                onPageChange={setPage}
                onPerPageChange={(value) => {
                  setPerPage(value);
                  setPage(1);
                }}
              />
            ) : null
          }
        >
          <RefetchBar active={loading && Boolean(data)} />
          {!data ? (
            <TableSkeleton rows={8} />
          ) : data.length === 0 ? (
            <TableEmpty
              icon={<ScrollText className="h-7 w-7" aria-hidden />}
              title="Keine Einträge"
              description={hasFilters ? "Für diese Filter gibt es keine Audit-Einträge." : "Es wurde noch nichts protokolliert."}
            />
          ) : (
            <AuditTable entries={data} />
          )}
        </DataTable>
      )}
    </div>
  );
}

export default function AuditLogPage() {
  return (
    <Suspense fallback={<TableSkeleton rows={8} />}>
      <AuditLog />
    </Suspense>
  );
}
