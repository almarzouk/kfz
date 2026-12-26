"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { CalendarDays } from "lucide-react";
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
  Badge,
  Button,
  KanbanBoard,
  KanbanCard,
  KanbanCardSkeleton,
  KanbanColumn,
  KanbanColumnBody,
  KanbanDragOverlay,
  KanbanEmptyColumn,
  LicensePlate,
  ParkedCar,
  carFrom,
  cn,
} from "@werkstattos/ui";
import { Can } from "@/components/auth/Can";
import { PLACES, placeOf } from "@/lib/hall/model";
import { canDropOnStatus } from "@/lib/work-orders/board";
import { formatCents } from "@/lib/work-orders/format";
import {
  useStatusTransitions,
  useTransitionWorkOrderStatus,
  useWorkOrders,
} from "@/lib/work-orders/hooks";
import type { WorkOrderListFilters, WorkOrderListItem, WorkOrderStatus } from "@/lib/work-orders/types";

const boardFilters: WorkOrderListFilters = { per_page: 100 };

type WorkOrderBoardProps = {
  search?: string;
  /** Only these columns; empty shows all. */
  statuses?: WorkOrderStatus[];
  /** Only orders with positions the customer still has to approve. */
  pendingOnly?: boolean;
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
  const { listeners, setNodeRef, transform, isDragging } = useDraggable({
    id: order.id,
    data: { order },
  });

  const style = transform
    ? { transform: `translate3d(${transform.x}px, ${transform.y}px, 0)` }
    : undefined;
  const scheduled = formatBoardDate(order.scheduled_at);
  const customer = order.customer_display_name ?? "Ohne Kunde";
  const hasMeta = Boolean(scheduled || order.has_pending_approval || order.priority === "high");

  return (
    <KanbanCard
      ref={setNodeRef}
      style={style}
      isDragging={isDragging}
      className="cursor-grab active:cursor-grabbing"
      {...listeners}
    >
      <div className="flex items-end gap-3">
        <ParkedCar car={carFrom(order.vehicle_model, order.vehicle_color, order.vehicle_plate)} plate={order.vehicle_plate} className="!w-[76px] shrink-0" />
        <div className="min-w-0 flex-1 pb-0.5 text-right">
          <LicensePlate size="sm">{order.vehicle_plate}</LicensePlate>
          <p className="mt-1.5 truncate text-sm text-slate-600" title={order.vehicle_model ?? undefined}>
            {order.vehicle_model}
          </p>
        </div>
      </div>

      <div className="mt-3 flex min-w-0 items-baseline justify-between gap-3">
        <span className="min-w-0 truncate text-[15px] font-bold text-slate-900" title={customer}>
          {customer}
        </span>
        <Can permission="work_orders.pricing">
          {order.gross_cents ? <span className="shrink-0 text-[15px] font-bold tabular-nums">{formatCents(order.gross_cents)}</span> : null}
        </Can>
      </div>
      <Link
        href={`/auftraege/${order.id}`}
        className="mt-0.5 inline-block text-sm font-medium tabular-nums text-slate-600 underline underline-offset-4 hover:text-slate-900"
        onClick={(event) => event.stopPropagation()}
        onPointerDown={(event) => event.stopPropagation()}
      >
        {order.number}
      </Link>

      {hasMeta ? (
        <div className="mt-3 flex min-w-0 flex-wrap items-center gap-1.5">
          {order.has_pending_approval ? <Badge variant="warning">Freigabe offen</Badge> : null}
          {order.priority === "high" ? <Badge variant="destructive">Eilig</Badge> : null}
          {scheduled ? (
            <span className="ml-auto inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-600">
              <CalendarDays className="size-3.5 shrink-0" aria-hidden />
              {scheduled}
            </span>
          ) : null}
        </div>
      ) : null}
    </KanbanCard>
  );
}

function BoardColumn({
  status,
  label,
  orders,
  alone,
}: {
  status: WorkOrderStatus;
  label: string;
  orders: WorkOrderListItem[];
  /** The only column on the board spreads its cards over the whole width. */
  alone?: boolean;
}) {
  const { setNodeRef, isOver } = useDroppable({ id: status });

  return (
    <KanbanColumn className={alone ? "w-full" : "w-[288px] snap-start"}>
      <div className="h-1.5 rounded-t-md" style={{ background: PLACES[placeOf(status)].color }} aria-hidden />
      <KanbanColumnBody ref={setNodeRef} isOver={isOver} className={cn("rounded-t-none", alone ? "grid grid-cols-[repeat(auto-fill,minmax(258px,1fr))] content-start min-h-0 gap-2.5" : "min-h-[420px]")}>
        <div className="col-span-full flex items-center gap-2 px-1 pb-0.5 pt-1">
          <h2 className="min-w-0 truncate text-base font-extrabold tracking-tight">{label}</h2>
          <span className={cn("text-lg font-extrabold tabular-nums", !alone && "ml-auto")}>{orders.length}</span>
        </div>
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
    <KanbanBoard className="snap-x scroll-px-4">
      {Array.from({ length: 6 }).map((_, index) => (
        <KanbanColumn key={index} className="w-[288px]">
          <div className="space-y-2.5 rounded-xl bg-slate-300/45 p-2.5">
            <KanbanCardSkeleton />
            <KanbanCardSkeleton />
          </div>
        </KanbanColumn>
      ))}
    </KanbanBoard>
  );
}

export function WorkOrderBoard({ search = "", statuses = [], pendingOnly = false }: WorkOrderBoardProps) {
  const [activeOrder, setActiveOrder] = useState<WorkOrderListItem | null>(null);
  const [showCompleted, setShowCompleted] = useState(false);
  const filters = useMemo(
    () => ({ ...boardFilters, q: search || undefined }),
    [search],
  );

  const { data, isLoading, isFetching, isError, refetch } = useWorkOrders(filters, true);
  const { data: transitions } = useStatusTransitions();
  const transitionStatus = useTransitionWorkOrderStatus(filters);
  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 8 } }));

  const orders = (data?.data ?? []).filter((order) => !pendingOnly || order.has_pending_approval);
  const columns = (transitions?.board_statuses ?? []).filter(
    (column) =>
      (statuses.length ? statuses.includes(column.value) : showCompleted || column.value !== "abgeschlossen") &&
      (!pendingOnly || orders.some((order) => order.status === column.value)),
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
      <div className="mb-3 flex flex-wrap items-center justify-between gap-x-3">
        <p className="text-sm text-slate-600">
          {isFetching && !isLoading ? "Wird aktualisiert" : columns.length > 1 ? "Karte in eine andere Spalte ziehen, um den Status zu ändern." : ""}
        </p>
        <button
          type="button"
          className={statuses.length || pendingOnly ? "hidden" : "-mx-2 min-h-9 shrink-0 rounded-md px-2 text-sm font-semibold text-slate-700 hover:bg-slate-300/50"}
          onClick={() => setShowCompleted((current) => !current)}
        >
          {showCompleted ? "Abgeschlossene ausblenden" : `Abgeschlossene anzeigen (${completedCount})`}
        </button>
      </div>

      {isLoading ? (
        <BoardSkeleton />
      ) : isError && !data ? (
        <div role="alert" className="flex flex-wrap items-center gap-4 rounded-xl bg-white px-5 py-4 font-semibold">
          Die Aufträge ließen sich nicht laden.
          <Button variant="secondary" onClick={() => void refetch()}>
            Noch einmal versuchen
          </Button>
        </div>
      ) : (
        <DndContext sensors={sensors} onDragStart={handleDragStart} onDragEnd={handleDragEnd}>
          <KanbanBoard className="snap-x scroll-px-4">
            {columns.map((column) => (
              <BoardColumn
                key={column.value}
                status={column.value}
                label={column.label}
                orders={ordersByStatus[column.value] ?? []}
                alone={columns.length === 1}
              />
            ))}
          </KanbanBoard>

          <DragOverlay dropAnimation={{ duration: 200, easing: "cubic-bezier(0.2, 0, 0, 1)" }}>
            {activeOrder ? (
              <KanbanDragOverlay className="flex rotate-2 items-end gap-3">
                <ParkedCar
                  car={carFrom(activeOrder.vehicle_model, activeOrder.vehicle_color, activeOrder.vehicle_plate)}
                  plate={activeOrder.vehicle_plate}
                  className="!w-[76px] shrink-0"
                />
                <div className="min-w-0 flex-1 pb-1 text-right">
                  <LicensePlate size="sm">{activeOrder.vehicle_plate}</LicensePlate>
                  <p className="mt-1.5 truncate text-sm font-bold">{activeOrder.customer_display_name}</p>
                </div>
              </KanbanDragOverlay>
            ) : null}
          </DragOverlay>
        </DndContext>
      )}
    </div>
  );
}
