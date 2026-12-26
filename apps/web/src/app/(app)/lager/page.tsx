"use client";

import { useQuery } from "@tanstack/react-query";
import { Choice, EmptyState, PageHeader, SearchInput, Skeleton, useUrlState } from "@werkstattos/ui";
import { apiFetchEnvelope } from "@/lib/api";
import { formatBillingCents } from "@/lib/billing/api";

type Part = {
  id: string;
  sku: string | null;
  name: string;
  category: string | null;
  unit: string | null;
  sale_price_cents: number | null;
  total_qty: number;
  min_stock: number;
  target_stock: number | null;
  below_minimum: boolean;
};

function asList<T>(value: T[] | { data?: T[] } | null | undefined): T[] {
  return Array.isArray(value) ? value : (value?.data ?? []);
}

const amount = (value: number, unit: string | null) => `${value.toLocaleString("de-DE")} ${unit ?? "Stk"}`;

export default function InventoryPage() {
  const [stock, setStock] = useUrlState<"alle" | "knapp">("bestand", "alle", ["alle", "knapp"]);
  const [search, setSearch] = useUrlState<string>("q", "");
  const { data, isLoading, isError } = useQuery({
    queryKey: ["parts"],
    queryFn: async () => asList((await apiFetchEnvelope<Part[] | { data: Part[] }>("/parts")).data),
  });

  const parts = data ?? [];
  const low = parts.filter((part) => part.below_minimum);
  const shown = (stock === "knapp" ? low : parts).filter((part) =>
    `${part.name} ${part.sku ?? ""} ${part.category ?? ""}`.toLowerCase().includes(search.trim().toLowerCase()),
  );
  const shelves = [...new Set(shown.map((part) => part.category ?? "Ohne Regal"))];

  return (
    <div className="space-y-5">
      <PageHeader
        title="Lager"
        description={
          parts.length
            ? low.length
              ? `${parts.length} Teile, ${low.length} davon unter dem Mindestbestand.`
              : `${parts.length} Teile, alle über dem Mindestbestand.`
            : "Bestände und Mindestmengen Ihrer Teile."
        }
      />
      {isLoading ? <Skeleton className="h-96 w-full rounded-xl" /> : null}
      {isError ? <p className="font-semibold text-red-700">Teile konnten nicht geladen werden.</p> : null}
      {!isLoading && !isError && parts.length === 0 ? (
        <EmptyState title="Noch keine Teile" description="Legen Sie das erste Ersatzteil an, um Bestände und Mindestmengen zu führen." />
      ) : null}

      {parts.length > 0 ? (
        <>
          <div className="flex flex-wrap items-center gap-3">
            <Choice
              label="Bestand"
              value={stock}
              onChange={setStock}
              options={[
                { value: "alle", label: "Alle", count: parts.length },
                { value: "knapp", label: "Nachbestellen", count: low.length },
              ]}
            />
            <SearchInput
              className="w-full sm:w-72"
              placeholder="Teil oder Nummer"
              aria-label="Teile durchsuchen"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
            />
          </div>
          <div className="shelf-board">
            {shelves.map((shelf) => (
              <section key={shelf} aria-label={shelf}>
                <h2>{shelf}</h2>
                <ul>
                  {shown
                    .filter((part) => (part.category ?? "Ohne Regal") === shelf)
                    .map((part) => {
                      const full = Math.max(part.target_stock ?? 0, part.total_qty, part.min_stock, 1);

                      return (
                        <li key={part.id} data-low={part.below_minimum || undefined}>
                          <p>
                            <b>{part.name}</b>
                            <strong>{amount(part.total_qty, part.unit)}</strong>
                          </p>
                          <span className="shelf-gauge" aria-hidden>
                            <i style={{ width: `${(part.total_qty / full) * 100}%` }} />
                            <u style={{ left: `${(part.min_stock / full) * 100}%` }} />
                          </span>
                          <p className="shelf-line">
                            <span>
                              {part.sku ?? "Ohne Nummer"}
                              {part.sale_price_cents ? `, ${formatBillingCents(part.sale_price_cents)}` : ""}
                            </span>
                            <span>
                              {part.below_minimum ? "Nachbestellen, " : ""}Minimum {amount(part.min_stock, part.unit)}
                            </span>
                          </p>
                        </li>
                      );
                    })}
                </ul>
              </section>
            ))}
          </div>
          {shown.length === 0 ? <p className="font-semibold">Kein Teil passt zu dieser Auswahl.</p> : null}
        </>
      ) : null}
    </div>
  );
}
