"use client";

import Link from "next/link";
import { useEffect, useMemo, useState } from "react";
import {
  Avatar,
  Badge,
  Button,
  Checkbox,
  DataTable,
  PageHeader,
  SearchInput,
  Table,
  TableBody,
  TableCell,
  TableCheckboxCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableIdentityCell,
  TablePagination,
  TableRow,
} from "@werkstattos/ui";
import { formatCents } from "@/lib/work-orders/format";
import { useWorkOrders } from "@/lib/work-orders/hooks";
import type { WorkOrderListItem } from "@/lib/work-orders/types";
import { statusBadgeVariant } from "@/lib/work-orders/types";
import { WorkOrderQuickCreateDialog } from "@/components/work-orders/work-order-quick-create-dialog";
import { Can } from "@/components/auth/Can";
import { usePermission } from "@/lib/auth/hooks";

function WorkOrderRow({
  order,
  selected,
  onToggle,
  showPricing,
}: {
  order: WorkOrderListItem;
  selected: boolean;
  onToggle: () => void;
  showPricing: boolean;
}) {
  return (
    <TableRow>
      <TableCheckboxCell>
        <Checkbox checked={selected} onChange={onToggle} aria-label={`${order.number} auswählen`} />
      </TableCheckboxCell>
      <TableCell>
        <Link href={`/auftraege/${order.id}`} className="block min-w-0">
          <TableIdentityCell
            primary={order.number}
            secondary={order.vehicle_plate ?? undefined}
          />
        </Link>
      </TableCell>
      <TableCell>
        <TableIdentityCell
          leading={<Avatar name={order.customer_display_name ?? ""} size="sm" />}
          primary={order.customer_display_name}
        />
      </TableCell>
      <TableCell>
        <Badge variant={statusBadgeVariant[order.status]} dot>
          {order.status_label ?? order.status}
        </Badge>
      </TableCell>
      {showPricing ? (
        <TableCell className="text-right font-medium tabular-nums text-slate-900">
          {formatCents(order.gross_cents)}
        </TableCell>
      ) : null}
    </TableRow>
  );
}

export function WorkOrderList({
  search: externalSearch,
  embedded = false,
}: {
  search?: string;
  embedded?: boolean;
} = {}) {
  const [search, setSearch] = useState("");
  const resolvedSearch = externalSearch ?? search;
  const [debouncedSearch, setDebouncedSearch] = useState("");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(25);
  const [createOpen, setCreateOpen] = useState(false);
  const [selected, setSelected] = useState<Set<string>>(new Set());

  useEffect(() => {
    const timer = window.setTimeout(() => setDebouncedSearch(resolvedSearch), 250);

    return () => window.clearTimeout(timer);
  }, [resolvedSearch]);

  // Jump back to page 1 whenever the search text changes.
  const [pageSearch, setPageSearch] = useState(resolvedSearch);
  if (pageSearch !== resolvedSearch) {
    setPageSearch(resolvedSearch);
    setPage(1);
  }

  const filters = useMemo(
    () => ({
      q: debouncedSearch || undefined,
      page,
      per_page: perPage,
    }),
    [debouncedSearch, page, perPage],
  );

  const { data, isLoading, isError } = useWorkOrders(filters);
  const orders = data?.data ?? [];
  const meta = data?.meta;
  const allSelected = orders.length > 0 && selected.size === orders.length;
  const showPricing = usePermission("work_orders.pricing");
  const columnCount = showPricing ? 5 : 4;

  function toggleAll() {
    setSelected(allSelected ? new Set() : new Set(orders.map((order) => order.id)));
  }

  function toggleOne(id: string) {
    setSelected((current) => {
      const next = new Set(current);
      if (next.has(id)) {
        next.delete(id);
      } else {
        next.add(id);
      }
      return next;
    });
  }

  return (
    <div className={embedded ? "h-full" : "flex h-full flex-col gap-5 overflow-y-auto"}>
      {!embedded ? (
        <PageHeader
          title="Auftragsliste"
          description="Alle Werkstattaufträge mit Filter nach Kennzeichen."
          actions={
            <Can permission="work_orders.create">
              <Button onClick={() => setCreateOpen(true)}>Neuer Auftrag</Button>
            </Can>
          }
          filters={
            <SearchInput
              placeholder="Kennzeichen, Auftragsnummer…"
              value={search}
              onChange={(event) => {
                setSearch(event.target.value);
                setPage(1);
              }}
              className="max-w-md"
            />
          }
        />
      ) : null}

      <DataTable
        footer={
          <TablePagination
            page={page}
            perPage={perPage}
            total={meta?.total ?? 0}
            onPageChange={setPage}
            onPerPageChange={(next) => {
              setPerPage(next);
              setPage(1);
            }}
          />
        }
      >
        <TableContainer className="max-h-[min(65vh,600px)]">
          <Table>
            <TableHead>
              <TableRow>
                <TableCheckboxCell>
                  <Checkbox checked={allSelected} onChange={toggleAll} aria-label="Alle auswählen" />
                </TableCheckboxCell>
                <TableHeaderCell sortable>Auftrag</TableHeaderCell>
                <TableHeaderCell>Kunde</TableHeaderCell>
                <TableHeaderCell>Status</TableHeaderCell>
                {showPricing ? (
                  <TableHeaderCell className="text-right" sortable>
                    Summe
                  </TableHeaderCell>
                ) : null}
              </TableRow>
            </TableHead>
            <TableBody>
              {isLoading ? (
                <tr>
                  <td colSpan={columnCount} className="px-5 py-8 text-sm text-slate-500">
                    Lade Aufträge…
                  </td>
                </tr>
              ) : isError ? (
                <tr>
                  <td colSpan={columnCount} className="px-5 py-8 text-sm text-rose-600">
                    Aufträge konnten nicht geladen werden.
                  </td>
                </tr>
              ) : orders.length === 0 ? (
                <tr>
                  <td colSpan={columnCount} className="px-5 py-8 text-sm text-slate-500">
                    Keine Aufträge gefunden.
                  </td>
                </tr>
              ) : (
                orders.map((order) => (
                  <WorkOrderRow
                    key={order.id}
                    order={order}
                    selected={selected.has(order.id)}
                    onToggle={() => toggleOne(order.id)}
                    showPricing={showPricing}
                  />
                ))
              )}
            </TableBody>
          </Table>
        </TableContainer>
      </DataTable>

      {!embedded ? (
        <WorkOrderQuickCreateDialog open={createOpen} onOpenChange={setCreateOpen} />
      ) : null}
    </div>
  );
}
