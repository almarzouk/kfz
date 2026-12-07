"use client";

import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { Suspense, useState } from "react";
import { Building2, ChevronRight } from "lucide-react";
import {
  DataTable,
  PageHeader,
  SearchInput,
  Select,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableIdentityCell,
  TablePagination,
  TableRow,
} from "@werkstattos/ui";
import { ErrorState, RefetchBar, TableEmpty, TableSkeleton } from "@/components/states";
import { PlanBadge, WorkshopStatusBadge } from "@/components/status-badges";
import { qs } from "@/lib/api";
import { formatDate, formatNumber } from "@/lib/format";
import type { PageMeta, Plan, WorkshopSummary } from "@/lib/types";
import { useApi, useDebounced } from "@/lib/use-api";

const statusOptions = [
  { value: "", label: "Alle Status" },
  { value: "active", label: "Aktiv" },
  { value: "trialing", label: "Testphase" },
  { value: "past_due", label: "Zahlung überfällig" },
  { value: "suspended", label: "Gesperrt" },
  { value: "cancelled", label: "Gekündigt" },
];

function WorkshopsList() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState(searchParams.get("status") ?? "");
  const [plan, setPlan] = useState(searchParams.get("plan") ?? "");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(25);
  const debouncedSearch = useDebounced(search);

  const { data: plans } = useApi<Plan[]>("/admin/plans");
  const { data, meta, error, loading, reload } = useApi<WorkshopSummary[], PageMeta>(
    `/admin/workshops${qs({ search: debouncedSearch, status, plan, page, per_page: perPage })}`,
  );

  const hasFilters = Boolean(debouncedSearch || status || plan);

  return (
    <div className="space-y-6">
      <PageHeader
        title="Werkstätten"
        description={meta ? `${formatNumber(meta.total)} Werkstätten auf der Plattform` : "Alle Werkstätten der Plattform"}
      />

      {error && !data ? (
        <ErrorState error={error} onRetry={reload} />
      ) : (
        <DataTable
          filters={
            <>
              <SearchInput
                className="w-full sm:w-72"
                placeholder="Name, Kürzel oder E-Mail suchen…"
                aria-label="Werkstätten suchen"
                value={search}
                onChange={(event) => {
                  setSearch(event.target.value);
                  setPage(1);
                }}
              />
              <div className="w-full sm:w-48">
                <Select
                  aria-label="Status filtern"
                  className="h-10 px-3.5"
                  value={status}
                  onChange={(event) => {
                    setStatus(event.target.value);
                    setPage(1);
                  }}
                >
                  {statusOptions.map((option) => (
                    <option key={option.value} value={option.value}>
                      {option.label}
                    </option>
                  ))}
                </Select>
              </div>
              <div className="w-full sm:w-48">
                <Select
                  aria-label="Tarif filtern"
                  className="h-10 px-3.5"
                  value={plan}
                  onChange={(event) => {
                    setPlan(event.target.value);
                    setPage(1);
                  }}
                >
                  <option value="">Alle Tarife</option>
                  {plans?.map((item) => (
                    <option key={item.key} value={item.key}>
                      {item.name}
                    </option>
                  ))}
                </Select>
              </div>
            </>
          }
          footer={
            meta && meta.total > 0 ? (
              <TablePagination
                page={meta.current_page}
                perPage={meta.per_page}
                total={meta.total}
                perPageOptions={[10, 25, 50, 100]}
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
            <TableSkeleton />
          ) : data.length === 0 ? (
            <TableEmpty
              icon={<Building2 className="h-7 w-7" aria-hidden />}
              title={hasFilters ? "Keine Werkstätten gefunden" : "Noch keine Werkstätten"}
              description={hasFilters ? "Passen Sie Suche oder Filter an." : "Sobald sich Werkstätten registrieren, erscheinen sie hier."}
            />
          ) : (
            <TableContainer>
              <Table>
                <TableHead>
                  <tr>
                    <TableHeaderCell>Werkstatt</TableHeaderCell>
                    <TableHeaderCell>Tarif</TableHeaderCell>
                    <TableHeaderCell>Status</TableHeaderCell>
                    <TableHeaderCell className="text-right">Nutzer</TableHeaderCell>
                    <TableHeaderCell>Registriert</TableHeaderCell>
                    <TableHeaderCell className="w-10">
                      <span className="sr-only">Öffnen</span>
                    </TableHeaderCell>
                  </tr>
                </TableHead>
                <TableBody>
                  {data.map((workshop) => (
                    <TableRow
                      key={workshop.id}
                      className="cursor-pointer"
                      onClick={() => router.push(`/werkstaetten/${workshop.id}`)}
                    >
                      <TableCell className="py-3.5">
                        <Link href={`/werkstaetten/${workshop.id}`} onClick={(event) => event.stopPropagation()}>
                          <TableIdentityCell primary={workshop.name} secondary={workshop.email ?? workshop.slug} />
                        </Link>
                      </TableCell>
                      <TableCell className="py-3.5">
                        <PlanBadge plan={workshop.plan} />
                      </TableCell>
                      <TableCell className="py-3.5">
                        <WorkshopStatusBadge status={workshop.billing_status} isSuspended={workshop.is_suspended} />
                      </TableCell>
                      <TableCell className="py-3.5 text-right tabular-nums">{formatNumber(workshop.users_count)}</TableCell>
                      <TableCell className="py-3.5 tabular-nums">{formatDate(workshop.created_at)}</TableCell>
                      <TableCell className="py-3.5 text-slate-300">
                        <ChevronRight className="h-4 w-4" aria-hidden />
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </TableContainer>
          )}
        </DataTable>
      )}
    </div>
  );
}

export default function WorkshopsPage() {
  return (
    <Suspense fallback={<TableSkeleton />}>
      <WorkshopsList />
    </Suspense>
  );
}
