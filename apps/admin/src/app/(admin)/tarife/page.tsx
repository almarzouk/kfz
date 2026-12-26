"use client";

import Link from "next/link";
import { useState } from "react";
import { Check, CreditCard, Minus } from "lucide-react";
import {
  Badge,
  Card,
  cn,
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
  TablePagination,
  TableRow,
} from "@werkstattos/ui";
import { ErrorState, KpiSkeleton, RefetchBar, TableEmpty, TableSkeleton } from "@/components/states";
import { PlanBadge, WorkshopStatusBadge } from "@/components/status-badges";
import { qs } from "@/lib/api";
import { formatCents, formatDate, formatNumber } from "@/lib/format";
import { billingStatusLabels, planLimitLabels } from "@/lib/labels";
import type { PageMeta, Plan, Subscription } from "@/lib/types";
import { useApi, useDebounced } from "@/lib/use-api";

export default function PlansPage() {
  const [tab, setTab] = useState("plans");
  const plans = useApi<Plan[]>("/admin/plans");

  return (
    <div className="space-y-6">
      <PageHeader title="Tarife & Abos" description="SaaS-Tarife der Plattform und die Abonnements der Werkstätten" />

      <div role="tablist" aria-label="Ansicht" className="flex gap-1 border-b border-slate-200">
        {[
          { id: "plans", label: "Tarife", count: plans.data?.length },
          { id: "subscriptions", label: "Abonnements" },
        ].map((item) => (
          <button
            key={item.id}
            type="button"
            role="tab"
            aria-selected={tab === item.id}
            onClick={() => setTab(item.id)}
            className={cn(
              "-mb-px flex items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium transition-colors",
              tab === item.id
                ? "border-brand-500 text-slate-900"
                : "border-transparent text-slate-500 hover:text-slate-800",
            )}
          >
            {item.label}
            {item.count !== undefined ? (
              <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[13px] tabular-nums text-slate-600">{item.count}</span>
            ) : null}
          </button>
        ))}
      </div>

      {tab === "plans" ? <PlanCards state={plans} /> : <SubscriptionsTable plans={plans.data ?? []} />}
    </div>
  );
}

function PlanCards({ state }: { state: ReturnType<typeof useApi<Plan[]>> }) {
  const { data, error, reload } = state;

  if (error && !data) return <ErrorState error={error} onRetry={reload} />;
  if (!data) return <KpiSkeleton count={3} />;
  if (data.length === 0) {
    return (
      <Card>
        <TableEmpty
          icon={<CreditCard className="h-7 w-7" aria-hidden />}
          title="Keine Tarife angelegt"
          description="Tarife werden mit `php artisan plans:sync` angelegt."
        />
      </Card>
    );
  }

  return (
    <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
      {data.map((plan) => (
        <Card key={plan.id} className="flex flex-col p-5">
          <div className="flex items-start justify-between gap-2">
            <div>
              <h2 className="text-lg font-extrabold tracking-tight text-slate-900">{plan.name}</h2>
              <p className="tabular-nums text-[13px] text-slate-400">{plan.key}</p>
            </div>
            {!plan.is_public ? <Badge variant="secondary">nicht öffentlich</Badge> : null}
          </div>

          <div className="mt-4">
            <p className="text-3xl font-bold tabular-nums tracking-tight text-slate-900">
              {formatCents(plan.price_monthly_cents)}
              <span className="ml-1 text-sm font-medium text-slate-500">/ Monat</span>
            </p>
            {plan.price_yearly_cents !== null ? (
              <p className="mt-1 text-sm text-slate-500">
                {formatCents(plan.price_yearly_cents)} / Jahr
              </p>
            ) : null}
          </div>

          <Link
            href={`/werkstaetten?plan=${plan.key}`}
            className="mt-4 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600 transition-colors hover:border-slate-300"
          >
            <span className="font-semibold tabular-nums text-slate-900">{formatNumber(plan.workshops_count)}</span>{" "}
            {plan.workshops_count === 1 ? "Werkstatt" : "Werkstätten"} in diesem Tarif
          </Link>

          <dl className="mt-4 space-y-1.5 text-sm">
            {Object.entries(plan.limits).map(([key, value]) => (
              <div key={key} className="flex justify-between gap-3">
                <dt className="text-slate-500">{planLimitLabels[key] ?? key}</dt>
                <dd className="font-medium tabular-nums text-slate-800">{value === null ? "unbegrenzt" : formatNumber(value)}</dd>
              </div>
            ))}
          </dl>

          <ul className="mt-4 space-y-1.5 border-t border-slate-100 pt-4 text-sm">
            {plan.features.map((feature) => (
              <li key={feature.key} className="flex items-center gap-2">
                {feature.enabled ? (
                  <Check className="h-4 w-4 shrink-0 text-emerald-500" aria-label="enthalten" />
                ) : (
                  <Minus className="h-4 w-4 shrink-0 text-slate-300" aria-label="nicht enthalten" />
                )}
                <span className={feature.enabled ? "text-slate-700" : "text-slate-400"}>{feature.label}</span>
              </li>
            ))}
          </ul>
        </Card>
      ))}
    </div>
  );
}

function SubscriptionsTable({ plans }: { plans: Plan[] }) {
  const [search, setSearch] = useState("");
  const [plan, setPlan] = useState("");
  const [status, setStatus] = useState("");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(25);
  const debouncedSearch = useDebounced(search);

  const { data, meta, error, loading, reload } = useApi<Subscription[], PageMeta>(
    `/admin/subscriptions${qs({ search: debouncedSearch, plan, status, page, per_page: perPage })}`,
  );

  if (error && !data) return <ErrorState error={error} onRetry={reload} />;

  return (
    <DataTable
      filters={
        <>
          <SearchInput
            className="w-full sm:w-72"
            placeholder="Werkstatt suchen…"
            aria-label="Werkstatt suchen"
            value={search}
            onChange={(event) => {
              setSearch(event.target.value);
              setPage(1);
            }}
          />
          <div className="w-full sm:w-44">
            <Select aria-label="Tarif filtern" className="h-10 px-3.5" value={plan} onChange={(event) => { setPlan(event.target.value); setPage(1); }}>
              <option value="">Alle Tarife</option>
              {plans.map((item) => (
                <option key={item.key} value={item.key}>
                  {item.name}
                </option>
              ))}
            </Select>
          </div>
          <div className="w-full sm:w-52">
            <Select aria-label="Status filtern" className="h-10 px-3.5" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }}>
              <option value="">Alle Status</option>
              {Object.entries(billingStatusLabels).map(([value, label]) => (
                <option key={value} value={value}>
                  {label}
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
        <TableEmpty icon={<CreditCard className="h-7 w-7" aria-hidden />} title="Keine Abonnements gefunden" />
      ) : (
        <TableContainer>
          <Table>
            <TableHead>
              <tr>
                <TableHeaderCell>Werkstatt</TableHeaderCell>
                <TableHeaderCell>Tarif</TableHeaderCell>
                <TableHeaderCell>Status</TableHeaderCell>
                <TableHeaderCell>Intervall</TableHeaderCell>
                <TableHeaderCell className="text-right">Preis / Monat</TableHeaderCell>
                <TableHeaderCell>Testphase bis</TableHeaderCell>
                <TableHeaderCell>Stripe</TableHeaderCell>
              </tr>
            </TableHead>
            <TableBody>
              {data.map((row) => (
                <TableRow key={row.company.id}>
                  <TableCell className="py-3">
                    <Link
                      href={`/werkstaetten/${row.company.id}`}
                      className="font-semibold text-slate-900 hover:text-brand-700 hover:underline"
                    >
                      {row.company.name}
                    </Link>
                  </TableCell>
                  <TableCell className="py-3">
                    <PlanBadge plan={row.plan} />
                  </TableCell>
                  <TableCell className="py-3">
                    <WorkshopStatusBadge status={row.billing_status} isSuspended={row.is_suspended} />
                  </TableCell>
                  <TableCell className="py-3">
                    {row.billing_cycle === "yearly" ? "jährlich" : row.billing_cycle === "monthly" ? "monatlich" : "–"}
                  </TableCell>
                  <TableCell className="py-3 text-right tabular-nums">{formatCents(row.monthly_price_cents)}</TableCell>
                  <TableCell className="py-3 tabular-nums">{formatDate(row.trial_ends_at)}</TableCell>
                  <TableCell className="py-3">
                    {row.has_stripe_subscription ? (
                      <Badge variant="success">
                        verknüpft
                      </Badge>
                    ) : (
                      <span className="text-slate-400">–</span>
                    )}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </TableContainer>
      )}
    </DataTable>
  );
}
