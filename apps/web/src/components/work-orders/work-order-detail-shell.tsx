"use client";

import Link from "next/link";
import {
  Badge,
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeaderCell,
  TableRow,
  type BadgeVariant,
} from "@werkstattos/ui";
import { ActionLink, RecordHeader } from "@/components/layout/record-header";
import { WorkOrderComments } from "@/components/work-orders/work-order-comments";
import { WorkOrderStatusSelect } from "@/components/work-orders/work-order-status-select";
import { Can } from "@/components/auth/Can";
import { WorkOrderMediaGallery } from "@/components/work-orders/work-order-media-gallery";
import { WorkOrderTimer } from "@/components/time/work-order-timer";
import { WorkOrderTasks } from "@/components/work-orders/work-order-tasks";
import { formatCents } from "@/lib/work-orders/format";
import {
  useTransitionWorkOrderStatus,
  useWorkOrder,
} from "@/lib/work-orders/hooks";
import { statusBadgeVariant } from "@/lib/work-orders/types";

type WorkOrderDetailShellProps = {
  workOrderId: string;
};

const APPROVAL: Record<string, { label: string; variant: BadgeVariant }> = {
  not_required: { label: "nicht nötig", variant: "secondary" },
  pending: { label: "offen", variant: "warning" },
  approved: { label: "freigegeben", variant: "success" },
  declined: { label: "abgelehnt", variant: "destructive" },
};

export function WorkOrderDetailShell({
  workOrderId,
}: WorkOrderDetailShellProps) {
  const { data: order, isLoading, isError } = useWorkOrder(workOrderId);
  const transitionStatus = useTransitionWorkOrderStatus();

  if (isLoading) {
    return <p className="px-6 py-8 text-sm text-slate-500">Lade Auftrag…</p>;
  }

  if (isError || !order) {
    return (
      <h1 className="text-xl font-extrabold text-red-700">Auftrag nicht gefunden.</h1>
    );
  }

  const vehicleTitle = [order.vehicle?.brand, order.vehicle?.model]
    .filter(Boolean)
    .join(" ");

  return (
    <div className="space-y-5">
      <RecordHeader
        title={order.number}
        car={{ model: vehicleTitle, color: order.vehicle?.color, plate: order.vehicle?.plate }}
        badge={<Badge variant={statusBadgeVariant[order.status]}>{order.status_label ?? order.status}</Badge>}
        facts={[
          order.vehicle?.id ? (
            <Link href={`/fahrzeuge/${order.vehicle.id}`}>{[order.vehicle.plate, vehicleTitle].filter(Boolean).join(", ")}</Link>
          ) : null,
          order.customer?.id ? <Link href={`/kunden/${order.customer.id}`}>{order.customer.display_name}</Link> : null,
        ]}
        actions={
          <>
            <Can permission="work_orders.update_status">
              {order.status === "fertig_zur_abholung" ? (
                <ActionLink href={`/auftraege/${order.id}/abschluss`}>Abschluss</ActionLink>
              ) : null}
            </Can>
            <Can permission="inspections.perform">
              <ActionLink href={`/annahme?work_order_id=${order.id}`}>Fahrzeug annehmen</ActionLink>
            </Can>
          </>
        }
      />

      <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div className="space-y-5">
          <section className="rounded-xl bg-white p-4">
            <WorkOrderStatusSelect
              current={order.status}
              currentLabel={order.status_label}
              allowed={order.allowed_next_statuses ?? []}
              disabled={transitionStatus.isPending}
              onSelect={(status) =>
                transitionStatus.mutate({ id: order.id, status })
              }
            />
          </section>

          <WorkOrderTimer
            workOrderId={order.id}
            workOrderNumber={order.number}
          />

          <section className="rounded-xl bg-white p-4">
            <div className="flex items-center justify-between">
              <h2 className="font-semibold text-slate-900">Positionen</h2>
              <p className="text-sm font-medium text-slate-700">
                {formatCents(order.totals?.gross_cents)}
              </p>
            </div>
            {order.items && order.items.length > 0 ? (
              <div className="mt-3 overflow-x-auto" tabIndex={0} role="group" aria-label="Positionen">
                <Table>
                  <TableHead>
                    <TableRow>
                      <TableHeaderCell>Titel</TableHeaderCell>
                      <TableHeaderCell>Menge</TableHeaderCell>
                      <TableHeaderCell className="text-right">
                        Netto
                      </TableHeaderCell>
                      <TableHeaderCell>Freigabe</TableHeaderCell>
                    </TableRow>
                  </TableHead>
                  <TableBody>
                    {order.items.map((item) => (
                      <TableRow key={item.id}>
                        <TableCell className="font-medium text-slate-900">
                          {item.title}
                        </TableCell>
                        <TableCell className="text-slate-600">
                          {Number(item.qty).toLocaleString("de-DE")} {item.unit}
                        </TableCell>
                        <TableCell className="text-right tabular-nums text-slate-900">
                          {formatCents(item.line_net_cents)}
                        </TableCell>
                        <TableCell>
                          <Badge variant={APPROVAL[item.approval_status]?.variant ?? "secondary"}>
                            {APPROVAL[item.approval_status]?.label ?? item.approval_status}
                          </Badge>
                        </TableCell>
                      </TableRow>
                    ))}
                  </TableBody>
                </Table>
              </div>
            ) : (
              <p className="mt-4 text-sm text-slate-500">
                Noch keine Positionen erfasst.
              </p>
            )}
          </section>

          <WorkOrderMediaGallery
            workOrderId={order.id}
            initialMedia={order.media}
          />

          <WorkOrderTasks workOrderId={order.id} initialTasks={order.tasks} />
        </div>

        <aside className="space-y-4">
          <section className="rounded-xl bg-white p-4">
            <h2 className="font-semibold text-slate-900">Kunde & Fahrzeug</h2>
            <dl className="mt-3 space-y-2 text-sm">
              <div>
                <dt className="text-slate-500">Kunde</dt>
                <dd>{order.customer?.display_name ?? "–"}</dd>
              </div>
              <div>
                <dt className="text-slate-500">Kennzeichen</dt>
                <dd>{order.vehicle?.plate ?? "–"}</dd>
              </div>
              {order.customer_wishes ? (
                <div>
                  <dt className="text-slate-500">Kundenwunsch</dt>
                  <dd className="whitespace-pre-wrap">
                    {order.customer_wishes}
                  </dd>
                </div>
              ) : null}
            </dl>
          </section>

          <WorkOrderComments
            workOrderId={order.id}
            initialComments={order.comments}
          />

          <section className="rounded-xl bg-white p-4">
            <h2 className="font-semibold text-slate-900">Verlauf</h2>
            {order.status_events && order.status_events.length > 0 ? (
              <ul className="mt-3 space-y-3 text-sm">
                {order.status_events.map((event) => (
                  <li key={event.id} className="border-b border-slate-50 pb-2">
                    <p className="font-medium text-slate-900">
                      {event.to_status_label ?? event.to_status}
                    </p>
                    <p className="text-[13px] text-slate-500">
                      {new Intl.DateTimeFormat("de-DE", {
                        dateStyle: "medium",
                        timeStyle: "short",
                      }).format(new Date(event.created_at))}
                    </p>
                  </li>
                ))}
              </ul>
            ) : (
              <p className="mt-3 text-sm text-slate-500">
                Noch keine Statusereignisse.
              </p>
            )}
          </section>
        </aside>
      </div>
    </div>
  );
}
