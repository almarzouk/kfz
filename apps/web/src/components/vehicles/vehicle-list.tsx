"use client";

import Link from "next/link";
import { useEffect, useMemo, useState } from "react";
import {
  Avatar,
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
import { useVehicles } from "@/lib/vehicles/hooks";
import type { Vehicle } from "@/lib/vehicles/types";

function VehicleRow({
  vehicle,
  selected,
  onToggle,
}: {
  vehicle: Vehicle;
  selected: boolean;
  onToggle: () => void;
}) {
  const label = [vehicle.brand, vehicle.model].filter(Boolean).join(" ") || "—";

  return (
    <TableRow>
      <TableCheckboxCell>
        <Checkbox checked={selected} onChange={onToggle} aria-label={`${vehicle.plate} auswählen`} />
      </TableCheckboxCell>
      <TableCell>
        <Link href={`/fahrzeuge/${vehicle.id}`} className="block min-w-0">
          <TableIdentityCell
            primary={<span className="font-mono">{vehicle.plate}</span>}
            secondary={label}
          />
        </Link>
      </TableCell>
      <TableCell>
        <TableIdentityCell
          leading={<Avatar name={vehicle.customer_display_name ?? "?"} size="sm" />}
          primary={vehicle.customer_display_name ?? "—"}
        />
      </TableCell>
      <TableCell className="text-right tabular-nums text-slate-500">
        {vehicle.latest_mileage_km ? `${vehicle.latest_mileage_km.toLocaleString("de-DE")} km` : "—"}
      </TableCell>
    </TableRow>
  );
}

export function VehicleList() {
  const [search, setSearch] = useState("");
  const [debouncedSearch, setDebouncedSearch] = useState("");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(25);
  const [selected, setSelected] = useState<Set<string>>(new Set());

  useEffect(() => {
    const timer = window.setTimeout(() => setDebouncedSearch(search), 250);

    return () => window.clearTimeout(timer);
  }, [search]);

  const filters = useMemo(
    () => ({
      q: debouncedSearch || undefined,
      page,
      per_page: perPage,
    }),
    [debouncedSearch, page, perPage],
  );

  const { data, isLoading, isError } = useVehicles(filters);
  const vehicles = data?.data ?? [];
  const meta = data?.meta;
  const allSelected = vehicles.length > 0 && selected.size === vehicles.length;

  function toggleAll() {
    setSelected(allSelected ? new Set() : new Set(vehicles.map((vehicle) => vehicle.id)));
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
        title="Fahrzeuge"
        description="Kennzeichen, HSN/TSN und Kilometerstände."
        actions={
          <Link href="/fahrzeuge/neu">
            <Button>+ Fahrzeug anlegen</Button>
          </Link>
        }
      />

      <DataTable
        filters={
          <SearchInput
            placeholder="Kennzeichen, FIN, Marke…"
            value={search}
            onChange={(event) => {
              setSearch(event.target.value);
              setPage(1);
            }}
            className="max-w-md"
          />
        }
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
        <TableContainer className="max-h-[min(65vh,640px)]">
          <Table>
            <TableHead>
              <TableRow>
                <TableCheckboxCell>
                  <Checkbox checked={allSelected} onChange={toggleAll} aria-label="Alle auswählen" />
                </TableCheckboxCell>
                <TableHeaderCell sortable>Fahrzeug</TableHeaderCell>
                <TableHeaderCell>Kunde</TableHeaderCell>
                <TableHeaderCell sortable className="text-right">
                  Km-Stand
                </TableHeaderCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {isLoading ? (
                <tr>
                  <td colSpan={4} className="px-6 py-8 text-sm text-slate-500">
                    Lade Fahrzeuge…
                  </td>
                </tr>
              ) : isError ? (
                <tr>
                  <td colSpan={4} className="px-6 py-8 text-sm text-rose-600">
                    Fahrzeuge konnten nicht geladen werden.
                  </td>
                </tr>
              ) : vehicles.length === 0 ? (
                <tr>
                  <td colSpan={4} className="px-6 py-8 text-sm text-slate-500">
                    Keine Fahrzeuge gefunden.
                  </td>
                </tr>
              ) : (
                vehicles.map((vehicle) => (
                  <VehicleRow
                    key={vehicle.id}
                    vehicle={vehicle}
                    selected={selected.has(vehicle.id)}
                    onToggle={() => toggleOne(vehicle.id)}
                  />
                ))
              )}
            </TableBody>
          </Table>
        </TableContainer>
      </DataTable>
    </div>
  );
}
