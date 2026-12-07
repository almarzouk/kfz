"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { CalendarDays, Car, GripVertical } from "lucide-react";
import {
  DndContext,
  DragOverlay,
  PointerSensor,
  useDraggable,
  useDroppable,
  useSensor,
  useSensors,
  type DragEndEvent,
  type DragStartEvent,
} from "@dnd-kit/core";
import {
  Avatar,
  Badge,
  KanbanBoard,
  KanbanCard,
  KanbanCardSkeleton,
  KanbanColumn,
  KanbanColumnBody,
  KanbanColumnHeader,
  KanbanDragOverlay,
  KanbanEmptyColumn,
  cn,
} from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { canDropOnStatus } from "@/lib/work-orders/board";
import { formatCents } from "@/lib/work-orders/format";
import {
  useStatusTransitions,
  useTransitionWorkOrderStatus,
  useWorkOrders,
} from "@/lib/work-orders/hooks";
import type { WorkOrderListFilters, WorkOrderListItem, WorkOrderStatus } from "@/lib/work-orders/types";

const boardFilters: WorkOrderListFilters = { per_page: 100 };

const statusColumnAccent: Record<WorkOrderStatus, string> = {
  anfrage: "bg-slate-400",
  termin_geplant: "bg-sky-500",
  fahrzeug_angenommen: "bg-indigo-500",
  diagnose: "bg-cyan-500",
  kva_versendet: "bg-amber-500",
  freigabe_erhalten: "bg-teal-500",
  in_arbeit: "bg-violet-500",
  qualitaetskontrolle: "bg-pink-500",
  fertig_zur_abholung: "bg-emerald-500",
  abgeschlossen: "bg-slate-500",
  storniert: "bg-rose-500",
  abgelehnt: "bg-rose-600",
};

const statusColumnSurface: Record<WorkOrderStatus, string> = {
  anfrage: "from-slate-50",
  termin_geplant: "from-sky-50",
  fahrzeug_angenommen: "from-indigo-50",
  diagnose: "from-cyan-50",
  kva_versendet: "from-amber-50",
  freigabe_erhalten: "from-teal-50",
  in_arbeit: "from-violet-50",
  qualitaetskontrolle: "from-pink-50",
  fertig_zur_abholung: "from-emerald-50",
  abgeschlossen: "from-slate-100",
  storniert: "from-rose-50",
  abgelehnt: "from-rose-50",
};

type WorkOrderBoardProps = {
  search?: string;
};

function formatBoardDate(value?: string | null): string | null {
  if (!value) {
    return null;
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return null;
  }

  return new Intl.DateTimeFormat("de-DE", {
    day: "2-digit",
    month: "short",
  }).format(date);
}

function BoardCard({ order }: { order: WorkOrderListItem }) {
  const { attributes, listeners, setNodeRef, transform, isDragging } = useDraggable({
    id: order.id,
    data: { order },
  });

  const style = transform
    ? { transform: `translate3d(${transform.x}px, ${transform.y}px, 0)` }
    : undefined;
  const scheduled = formatBoardDate(order.scheduled_at);
  const plate = order.vehicle_plate ?? "—";
  const customer = order.customer_display_name ?? "—";
  const hasMeta = Boolean(scheduled || order.has_pending_approval || order.priority === "high");

  return (
    <KanbanCard
      ref={setNodeRef}
      style={style}
      isDragging={isDragging}
      className="cursor-grab shadow-sm shadow-slate-900/5 active:cursor-grabbing"
      {...listeners}
      {...attributes}
    >
      <div className="min-w-0 space-y-3">
        <div className="flex items-center gap-2">
          <Link
            href={`/auftraege/${order.id}`}
            className="min-w-0 truncate text-[13px] font-semibold text-brand-600 hover:text-brand-700 hover:underline"
            title={order.number ?? undefined}
            onClick={(event) => event.stopPropagation()}
            onPointerDown={(event) => event.stopPropagation()}
          >
            {order.number}
          </Link>
          <GripVertical
            className="ml-auto h-4 w-4 shrink-0 text-slate-300 opacity-0 transition-opacity group-hover:opacity-100"
            strokeWidth={1.75}
            aria-hidden
          />
        </div>

        <div className="flex min-w-0 items-center gap-2.5">
          <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
            <Car className="h-4 w-4" strokeWidth={1.75} />
          </span>
          <div className="min-w-0">
            <p className="truncate font-mono text-sm font-semibold tracking-tight text-slate-900" title={plate}>
              {plate}
            </p>
            {order.vehicle_model ? (
              <p className="truncate text-xs text-slate-500" title={order.vehicle_model}>
                {order.vehicle_model}
              </p>
            ) : null}
          </div>
        </div>

        <div className="flex min-w-0 items-center gap-2 border-t border-slate-100 pt-3">
          <Avatar name={order.customer_display_name ?? ""} size="sm" className="h-7 w-7 text-[10px]" />
          <span className="min-w-0 flex-1 truncate text-xs font-medium text-slate-600" title={customer}>
            {customer}
          </span>
          <Can permission="work_orders.pricing">
            {order.gross_cents ? (
              <span className="shrink-0 text-xs font-semibold tabular-nums text-slate-800">
                {formatCents(order.gross_cents)}
              </span>
            ) : null}
          </Can>
        </div>

        {hasMeta ? (
          <div className="flex min-w-0 flex-wrap items-center gap-1.5">
            {order.has_pending_approval ? (
              <Badge variant="warning" shape="rounded">
                Freigabe
              </Badge>
            ) : null}
            {order.priority === "high" ? (
              <Badge variant="destructive" shape="rounded" dot>
                Hoch
              </Badge>
            ) : null}
            {scheduled ? (
              <span className="inline-flex min-w-0 items-center gap-1 truncate text-[11px] font-medium text-slate-500">
                <CalendarDays className="h-3 w-3 shrink-0" strokeWidth={1.75} />
                {scheduled}
              </span>
            ) : null}
          </div>
        ) : null}
      </div>
    </KanbanCard>
  );
}

function BoardColumn({
  status,
  label,
  orders,
}: {
  status: WorkOrderStatus;
  label: string;
  orders: WorkOrderListItem[];
}) {
  const { setNodeRef, isOver } = useDroppable({ id: status });

  return (
    <KanbanColumn className="w-[300px]">
      <KanbanColumnHeader
        title={label}
        count={orders.length}
        accentClassName={statusColumnAccent[status]}
      />
      <KanbanColumnBody
        ref={setNodeRef}
        isOver={isOver}
        className={cn(
          "min-h-[calc(100vh-280px)] bg-gradient-to-b to-slate-50/80",
          statusColumnSurface[status],
        )}
      >
        {orders.length === 0 ? (
          <KanbanEmptyColumn />
        ) : (
          orders.map((order) => <BoardCard key={order.id} order={order} />)
        )}
      </KanbanColumnBody>
    </KanbanColumn>
  );
}

function BoardSkeleton() {
  return (
    <KanbanBoard className="min-h-0 flex-1">
      {Array.from({ length: 6 }).map((_, index) => (
        <KanbanColumn key={index} className="w-[300px]">
          <div className="mb-3 h-5 w-32 animate-pulse rounded-lg bg-slate-200/70" />
          <div className="space-y-2.5 rounded-2xl bg-slate-50/70 p-2.5">
            <KanbanCardSkeleton />
            <KanbanCardSkeleton />
          </div>
        </KanbanColumn>
      ))}
    </KanbanBoard>
  );
}

export function WorkOrderBoard({ search = "" }: WorkOrderBoardProps) {
  const [activeOrder, setActiveOrder] = useState<WorkOrderListItem | null>(null);
  const [showCompleted, setShowCompleted] = useState(false);
  const filters = useMemo(
    () => ({ ...boardFilters, q: search || undefined }),
    [search],
  );

  const { data, isLoading, isFetching } = useWorkOrders(filters, true);
  const { data: transitions } = useStatusTransitions();
  const transitionStatus = useTransitionWorkOrderStatus(filters);
  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 8 } }));

  const orders = data?.data ?? [];
  const columns = (transitions?.board_statuses ?? []).filter(
    (column) => showCompleted || column.value !== "abgeschlossen",
  );
  const completedCount = orders.filter((order) => order.status === "abgeschlossen").length;

  const ordersByStatus = useMemo(() => {
    const grouped = Object.fromEntries(
      columns.map((column) => [column.value, [] as WorkOrderListItem[]]),
    ) as Record<WorkOrderStatus, WorkOrderListItem[]>;

    for (const order of orders) {
      grouped[order.status]?.push(order);
    }

    return grouped;
  }, [columns, orders]);

  function handleDragStart(event: DragStartEvent) {
    const order = event.active.data.current?.order as WorkOrderListItem | undefined;
    setActiveOrder(order ?? null);
  }

  function handleDragEnd(event: DragEndEvent) {
    setActiveOrder(null);

    const order = event.active.data.current?.order as WorkOrderListItem | undefined;
    const targetStatus = event.over?.id as WorkOrderStatus | undefined;

    if (!order || !targetStatus || targetStatus === order.status) {
      return;
    }

    if (!canDropOnStatus(order, targetStatus)) {
      return;
    }

    transitionStatus.mutate({ id: order.id, status: targetStatus });
  }

  return (
    <div className="flex min-h-0 flex-1 flex-col">
      <div className="mb-3 flex items-center justify-between gap-3">
        {isFetching && !isLoading ? (
          <p className="text-xs text-slate-400">Aktualisiert alle 15 s…</p>
        ) : (
          <p className="text-xs text-slate-400">Karten ziehen, um den Status zu ändern.</p>
        )}
        <button
          type="button"
          className="text-xs font-medium text-slate-500 hover:text-slate-800"
          onClick={() => setShowCompleted((current) => !current)}
        >
          {showCompleted ? "Abgeschlossene ausblenden" : `Abgeschlossene anzeigen (${completedCount})`}
        </button>
      </div>

      {isLoading ? (
        <BoardSkeleton />
      ) : (
        <DndContext sensors={sensors} onDragStart={handleDragStart} onDragEnd={handleDragEnd}>
          <KanbanBoard className="min-h-0 flex-1">
            {columns.map((column) => (
              <BoardColumn
                key={column.value}
                status={column.value}
                label={column.label}
                orders={ordersByStatus[column.value] ?? []}
              />
            ))}
          </KanbanBoard>

          <DragOverlay dropAnimation={{ duration: 200, easing: "cubic-bezier(0.2, 0, 0, 1)" }}>
            {activeOrder ? (
              <KanbanDragOverlay className="w-[300px] overflow-hidden">
                <p className="truncate text-[13px] font-semibold text-brand-600">{activeOrder.number}</p>
                <p className="mt-2 truncate font-mono text-sm font-semibold tracking-tight text-slate-900">
                  {activeOrder.vehicle_plate}
                </p>
                {activeOrder.vehicle_model ? (
                  <p className="mt-0.5 truncate text-xs text-slate-500">{activeOrder.vehicle_model}</p>
                ) : null}
                <div className="mt-3 flex min-w-0 items-center gap-2 border-t border-slate-100 pt-3">
                  <span className="min-w-0 truncate text-xs text-slate-600">
                    {activeOrder.customer_display_name}
                  </span>
                </div>
              </KanbanDragOverlay>
            ) : null}
          </DragOverlay>
        </DndContext>
      )}
    </div>
  );
}
