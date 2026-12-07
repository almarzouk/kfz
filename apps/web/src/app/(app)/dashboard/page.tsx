"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import {
  Calendar,
  ChevronDown,
  Coins,
  Plus,
  Sparkles,
  TriangleAlert,
  Clock,
} from "lucide-react";
import {
  Avatar,
  Badge,
  Button,
  DataTable,
  PageHeader,
  StatCard,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TablePagination,
  TableRow,
} from "@werkstattos/ui";
import { useMe } from "@/lib/auth/hooks";
import { useDashboard } from "@/lib/dashboard/hooks";
import { formatEuro } from "@/lib/dashboard/api";
import { statusBadgeVariant } from "@/lib/work-orders/types";
import { WorkOrderQuickCreateDialog } from "@/components/work-orders/work-order-quick-create-dialog";
import { Can } from "@/components/auth/Can";
import { useState } from "react";

export default function DashboardPage() {
  const t = useTranslations();
  const router = useRouter();
  const { data: me } = useMe();
  const { data, isLoading, isError } = useDashboard();
  const [createOpen, setCreateOpen] = useState(false);
  const firstName = me?.user.name.split(/\s+/)[0] ?? "…";

  if (isLoading) {
    return <p className="text-sm text-slate-500">Dashboard wird geladen…</p>;
  }

  if (isError || !data) {
    return <p className="text-sm text-red-600">Dashboard konnte nicht geladen werden.</p>;
  }

  const kpis = [
    {
      labelKey: "Dashboard.revenueMtd",
      value: formatEuro(data.kpis.revenue_mtd_cents),
      change:
        data.kpis.revenue_mtd_change_percent !== null
          ? `${data.kpis.revenue_mtd_change_percent > 0 ? "+" : ""}${data.kpis.revenue_mtd_change_percent} %`
          : "—",
      positive: (data.kpis.revenue_mtd_change_percent ?? 0) >= 0,
      tone: "brand" as const,
      icon: Coins,
    },
    {
      labelKey: "Dashboard.openApprovals",
      value: String(data.kpis.open_approvals_count),
      change:
        data.kpis.open_approvals_urgent_count > 0
          ? `${data.kpis.open_approvals_urgent_count} dringend`
          : "aktuell",
      positive: data.kpis.open_approvals_urgent_count === 0,
      tone: "amber" as const,
      icon: Clock,
    },
    {
      labelKey: "Dashboard.overdueInvoices",
      value: formatEuro(data.kpis.overdue_invoices_cents),
      change: `${data.kpis.overdue_invoices_count} Rechnungen`,
      positive: data.kpis.overdue_invoices_count === 0,
      tone: "rose" as const,
      icon: TriangleAlert,
    },
    {
      labelKey: "Dashboard.todayAppointments",
      value: String(data.kpis.today_appointments_count),
      change: `${data.kpis.today_appointments_open_count} offen`,
      positive: true,
      tone: "sky" as const,
      icon: Calendar,
    },
  ];

  return (
 <div className="flex flex-col gap-5">
      <PageHeader
        title={`${t("Dashboard.greeting")}, ${firstName}!`}
        description={t("Dashboard.subtitle")}
        actions={
          <>
 <Button variant="outline" className="gap-2" onClick={() => router.push("/auftraege")}>
              Aufträge
 <ChevronDown className="h-4 w-4 text-slate-400" />
            </Button>
            <Can permission="work_orders.create">
              <Button className="gap-2" onClick={() => setCreateOpen(true)}>
                <Plus className="h-4 w-4" />
                Neuer Auftrag
              </Button>
            </Can>
          </>
        }
      />

 <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {kpis.map((kpi) => {
          const Icon = kpi.icon;

          return (
            <StatCard
              key={kpi.labelKey}
              label={t(kpi.labelKey)}
              value={kpi.value}
              tone={kpi.tone}
 icon={<Icon className="h-5 w-5" strokeWidth={1.75} />}
              trend={{ value: kpi.change, positive: kpi.positive }}
            />
          );
        })}
      </div>

 <div className="grid gap-3 xl:grid-cols-[1fr_1fr_320px]">
 <section className="rounded-xl border border-slate-200 bg-white p-5">
 <div className="flex items-center gap-2">
 <Sparkles className="h-5 w-5 text-brand-600" />
 <h2 className="text-base font-semibold text-slate-900">Automatisierung</h2>
          </div>
 <dl className="mt-4 grid grid-cols-2 gap-4 text-sm">
            <div>
 <dt className="text-slate-500">Zugerechneter Umsatz (Monat)</dt>
 <dd className="text-lg font-semibold text-slate-900">
                {formatEuro(data.automation.attributed_revenue_mtd_cents)}
              </dd>
            </div>
            <div>
 <dt className="text-slate-500">Zugerechneter Umsatz (gesamt)</dt>
 <dd className="text-lg font-semibold text-slate-900">
                {formatEuro(data.automation.attributed_revenue_cents)}
              </dd>
            </div>
            <div>
 <dt className="text-slate-500">Geplante Sendungen</dt>
 <dd className="text-lg font-semibold text-slate-900">
                {data.automation.next_sends_count}
              </dd>
            </div>
            <div>
 <dt className="text-slate-500">Protokoll</dt>
              <dd>
 <Link href="/automationen/protokoll" className="text-sm font-medium text-brand-600 hover:underline">
                  Ausführungen ansehen
                </Link>
              </dd>
            </div>
          </dl>
          {data.automation.next_sends.length > 0 && (
 <ul className="mt-4 space-y-2 text-sm text-slate-600">
              {data.automation.next_sends.map((send) => (
 <li key={send.id} className="flex justify-between gap-3">
                  <span>{send.recipe_name ?? "Automation"}</span>
 <span className="tabular-nums text-slate-400">
                    {send.planned_at ? new Date(send.planned_at).toLocaleString("de-DE") : "—"}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </section>

 <section className="rounded-xl border border-slate-200 bg-white p-5">
 <h2 className="text-base font-semibold text-slate-900">Heute</h2>
 <div className="mt-4 space-y-4">
            <div>
 <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                Termine
              </h3>
 <ul className="mt-2 space-y-2 text-sm">
                {data.today.appointments.map((appointment) => (
 <li key={appointment.id} className="flex justify-between gap-3">
                    <span>
                      {appointment.title} · {appointment.vehicle_plate}
                    </span>
 <span className="tabular-nums text-slate-500">
                      {appointment.starts_at
                        ? new Date(appointment.starts_at).toLocaleTimeString("de-DE", {
                            hour: "2-digit",
                            minute: "2-digit",
                          })
                        : "—"}
                    </span>
                  </li>
                ))}
              </ul>
            </div>
            <div>
 <h3 className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                Abholbereit
              </h3>
 <ul className="mt-2 space-y-2 text-sm">
                {data.today.ready_for_pickup.map((order) => (
                  <li key={order.id}>
 <Link href={`/auftraege/${order.id}`} className="text-brand-700 hover:underline">
                      {order.number} · {order.vehicle_plate}
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          </div>
        </section>

 <section className="rounded-xl border border-slate-200 bg-white p-5">
 <h2 className="text-base font-semibold text-slate-900">Auslastung (7 Tage)</h2>
 <div className="mt-4 flex h-40 items-end gap-2">
            {data.utilization.days.map((day) => (
 <div key={day.date} className="flex flex-1 flex-col items-center gap-2">
 <div className="flex h-28 w-full items-end rounded-md bg-slate-100">
                  <div
 className="w-full rounded-md bg-brand-500"
                    style={{ height: `${day.utilization_percent}%` }}
                  />
                </div>
 <span className="text-[10px] tabular-nums text-slate-500">
                  {new Date(day.date).toLocaleDateString("de-DE", {
                    weekday: "short",
                  })}
                </span>
              </div>
            ))}
          </div>
        </section>
      </div>

      <DataTable
        title="Aktuelle Aufträge"
        description="Die neuesten Aufträge und ihr Status."
        footer={
          <TablePagination page={1} perPage={25} total={data.recent_orders.length} />
        }
      >
        <TableContainer>
 <Table className="min-w-[760px]">
            <TableHead>
              <TableRow>
                <TableHeaderCell sortable>Auftrag</TableHeaderCell>
                <TableHeaderCell sortable>Fahrzeug</TableHeaderCell>
                <TableHeaderCell>Kunde</TableHeaderCell>
                <TableHeaderCell>Status</TableHeaderCell>
                <TableHeaderCell className="text-right">Betrag</TableHeaderCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {data.recent_orders.map((order) => (
                <TableRow key={order.id}>
                  <TableCell className="font-semibold tabular-nums text-slate-900">
 <Link href={`/auftraege/${order.id}`} className="hover:text-brand-700">
                      {order.number}
                    </Link>
                  </TableCell>
                  <TableCell>
 <div className="font-medium text-slate-900">{order.vehicle_model}</div>
 <div className="text-xs tabular-nums text-slate-400">{order.vehicle_plate}</div>
                  </TableCell>
                  <TableCell>
 <div className="flex items-center gap-3">
                      <Avatar name={order.customer_name ?? "?"} size="sm" />
 <span className="font-medium text-slate-700">{order.customer_name}</span>
                    </div>
                  </TableCell>
                  <TableCell>
                    <Badge
                      variant={statusBadgeVariant[order.status as keyof typeof statusBadgeVariant] ?? "status-diagnose"}
                      dot
                    >
                      {order.status_label ?? order.status}
                    </Badge>
                  </TableCell>
 <TableCell className="text-right font-semibold tabular-nums text-slate-900">
                    {formatEuro(order.gross_cents)}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </TableContainer>
      </DataTable>

      <WorkOrderQuickCreateDialog open={createOpen} onOpenChange={setCreateOpen} />
    </div>
  );
}
