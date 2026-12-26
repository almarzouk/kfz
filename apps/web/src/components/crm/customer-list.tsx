"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import {
  Avatar,
  Button,
  Checkbox,
  DataTable,
  EmptyState,
  PageHeader,
  SearchInput,
  SkeletonTable,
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
  TableTags,
  Tabs,
} from "@werkstattos/ui";
import { useCustomers } from "@/lib/crm/hooks";
import type { Customer, CustomerType } from "@/lib/crm/types";
import { CustomerQuickCreateDialog } from "@/components/crm/customer-quick-create-dialog";

function useDebouncedValue<T>(value: T, delayMs: number): T {
  const [debounced, setDebounced] = useState(value);

  useEffect(() => {
    const timer = window.setTimeout(() => setDebounced(value), delayMs);

    return () => window.clearTimeout(timer);
  }, [value, delayMs]);

  return debounced;
}

function CustomerRow({
  customer,
  selected,
  onToggle,
}: {
  customer: Customer;
  selected: boolean;
  onToggle: () => void;
}) {
  return (
    <TableRow>
      <TableCheckboxCell>
        <Checkbox
          checked={selected}
          onChange={onToggle}
          aria-label={`${customer.display_name} auswählen`}
        />
      </TableCheckboxCell>
      <TableCell>
        <Link href={`/kunden/${customer.id}`} className="block min-w-0">
          <TableIdentityCell
            leading={<Avatar name={customer.display_name} size="sm" />}
            primary={customer.display_name}
            secondary={customer.email ?? customer.phone ?? customer.mobile ?? "–"}
          />
        </Link>
      </TableCell>
      <TableCell className="text-slate-600">
        {customer.phone ?? customer.mobile ?? "–"}
      </TableCell>
      <TableCell>
        <TableTags
          tags={[
            {
              label: customer.type === "business" ? "Gewerblich" : "Privat",
              tone: customer.type === "business" ? "lavender" : "mint",
            },
            {
              label: `${customer.vehicles_count ?? 0} Fzg.`,
              tone: "slate",
            },
          ]}
        />
      </TableCell>
    </TableRow>
  );
}

export function CustomerList() {
  const [search, setSearch] = useState("");
  const [typeFilter, setTypeFilter] = useState<CustomerType | "all">("all");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(25);
  const [createOpen, setCreateOpen] = useState(false);
  const [selected, setSelected] = useState<Set<string>>(new Set());

  const debouncedSearch = useDebouncedValue(search, 250);

  // Jump back to page 1 whenever the search, type filter or page size changes.
  const filterKey = `${debouncedSearch}|${typeFilter}|${perPage}`;
  const [pageFilterKey, setPageFilterKey] = useState(filterKey);
  if (pageFilterKey !== filterKey) {
    setPageFilterKey(filterKey);
    setPage(1);
  }

  const filters = {
    q: debouncedSearch || undefined,
    type: typeFilter === "all" ? undefined : typeFilter,
    page,
    per_page: perPage,
  };

  const { data, isLoading, isFetching } = useCustomers(filters);
  const customers = data?.data ?? [];
  const total = data?.meta?.total ?? 0;
  const allSelected = customers.length > 0 && selected.size === customers.length;

  function toggleAll() {
    setSelected(allSelected ? new Set() : new Set(customers.map((customer) => customer.id)));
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
    <div className="flex flex-col gap-5">
      <PageHeader
        title="Kunden"
        description="Kundenstammdaten verwalten, suchen und filtern."
        actions={
          <Button onClick={() => setCreateOpen(true)}>+ Neuer Kunde</Button>
        }
      />

      <DataTable
        tabs={
          <Tabs
            items={[
              { id: "all", label: "Alle", count: total || undefined },
              { id: "private", label: "Privat" },
              { id: "business", label: "Gewerblich" },
            ]}
            activeId={typeFilter}
            onChange={(id) => setTypeFilter(id as CustomerType | "all")}
          />
        }
        filters={
          <SearchInput
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Name, E-Mail oder Telefon suchen…"
            className="w-full sm:max-w-md"
          />
        }
        footer={
          <TablePagination
            page={page}
            perPage={perPage}
            total={total}
            onPageChange={setPage}
            onPerPageChange={(next) => {
              setPerPage(next);
              setPage(1);
            }}
          />
        }
      >
        <TableContainer className="max-h-[min(65vh,640px)]">
          <Table>
            <TableHead>
              <TableRow>
                <TableCheckboxCell>
                  <Checkbox checked={allSelected} onChange={toggleAll} aria-label="Alle auswählen" />
                </TableCheckboxCell>
                <TableHeaderCell sortable>Kunde</TableHeaderCell>
                <TableHeaderCell sortable>Telefon</TableHeaderCell>
                <TableHeaderCell>Tags</TableHeaderCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {isLoading ? (
                <tr>
                  <td colSpan={4} className="px-5 py-8">
                    <SkeletonTable rows={6} />
                  </td>
                </tr>
              ) : customers.length === 0 ? (
                <tr>
                  <td colSpan={4} className="px-5 py-4">
                    <EmptyState
                      title="Keine Kunden gefunden"
                      description="Legen Sie Ihren ersten Kunden an oder passen Sie die Suche an."
                      action={{
                        label: "Ersten Kunden anlegen",
                        onClick: () => setCreateOpen(true),
                      }}
                    />
                  </td>
                </tr>
              ) : (
                customers.map((customer) => (
                  <CustomerRow
                    key={customer.id}
                    customer={customer}
                    selected={selected.has(customer.id)}
                    onToggle={() => toggleOne(customer.id)}
                  />
                ))
              )}
            </TableBody>
          </Table>
        </TableContainer>
      </DataTable>

      {isFetching && !isLoading ? (
        <p className="text-[13px] text-slate-400">Wird aktualisiert…</p>
      ) : null}

      <CustomerQuickCreateDialog open={createOpen} onOpenChange={setCreateOpen} />
    </div>
  );
}
