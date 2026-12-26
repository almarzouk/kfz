"use client";

import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import {
  Badge,
  DataTable,
  EmptyState,
  LicensePlate,
  PageHeader,
  Skeleton,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableRow,
  useUrlState,
} from "@werkstattos/ui";
import { FeatureGate } from "@/components/auth/FeatureGate";
import { UpsellCard } from "@/components/auth/UpsellCard";
import { apiFetchEnvelope } from "@/lib/api";
import { formatDeDate } from "@/lib/format-date";
import { formatEuro } from "@/lib/portal/api";

type SubscriptionProduct = {
  id: string;
  name: string;
  description?: string | null;
  price_cents: number;
  interval: string;
  active: boolean;
};

type CustomerSubscription = {
  id: string;
  status: string;
  started_at: string | null;
  current_period_end: string | null;
  cancel_at: string | null;
  product_snapshot: { product_id?: string; name?: string; price_cents?: number; interval?: string };
  vehicle?: { id: string; plate: string | null } | null;
};

const STATUS: Record<string, string> = { active: "läuft", cancelled: "gekündigt", paused: "pausiert", past_due: "Zahlung offen" };
const every = (interval?: string) => (interval === "yearly" ? "im Jahr" : "im Monat");

export default function SubscriptionsPage() {
  return (
    <FeatureGate feature="subscriptions_module" fallback={<UpsellCard feature="subscriptions_module" />}>
      <Subscriptions />
    </FeatureGate>
  );
}

function Subscriptions() {
  const [picked, setPicked] = useUrlState<string>("produkt", "");
  const { data: products = [] } = useQuery({
    queryKey: ["subscription-products"],
    queryFn: async () => (await apiFetchEnvelope<SubscriptionProduct[]>("/subscription-products")).data,
  });
  const { data: contracts = [], isLoading } = useQuery({
    queryKey: ["customer-subscriptions"],
    queryFn: async () => (await apiFetchEnvelope<CustomerSubscription[]>("/customer-subscriptions")).data,
  });

  const of = (product: SubscriptionProduct) => contracts.filter((contract) => contract.product_snapshot.product_id === product.id);
  const shown = picked ? contracts.filter((contract) => contract.product_snapshot.product_id === picked) : contracts;

  return (
    <div className="space-y-5">
      <PageHeader title="Werkstatt-Abos" description="Ein Klick auf ein Abo zeigt nur dessen Verträge." />

      {products.length > 0 ? (
        <ul className="grid grid-cols-1 gap-3 md:grid-cols-3">
          {products.map((product) => {
            const count = of(product).length;

            return (
              <li key={product.id}>
                <button type="button" className="abo" aria-pressed={picked === product.id} onClick={() => setPicked(picked === product.id ? "" : product.id)}>
                  <b>{product.name}</b>
                  {product.description ? <span>{product.description}</span> : null}
                  <span className="abo-foot">
                    <strong>{formatEuro(product.price_cents)}</strong>
                    <span>{every(product.interval)}</span>
                    <em>{count === 1 ? "1 Vertrag" : `${count} Verträge`}</em>
                  </span>
                </button>
              </li>
            );
          })}
        </ul>
      ) : null}

      {isLoading ? (
        <Skeleton className="h-80 w-full rounded-xl" />
      ) : shown.length === 0 ? (
        <EmptyState title="Noch keine Verträge" description="Sobald ein Kunde ein Abo abschließt, steht der Vertrag hier." />
      ) : (
        <DataTable>
          <TableContainer>
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell>Fahrzeug</TableHeaderCell>
                  <TableHeaderCell>Abo</TableHeaderCell>
                  <TableHeaderCell>Seit</TableHeaderCell>
                  <TableHeaderCell>Bezahlt bis</TableHeaderCell>
                  <TableHeaderCell>Stand</TableHeaderCell>
                  <TableHeaderCell className="text-right">Preis</TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {shown.map((contract) => (
                  <TableRow key={contract.id}>
                    <TableCell>
                      {contract.vehicle ? (
                        <Link href={`/fahrzeuge/${contract.vehicle.id}`}>
                          <LicensePlate size="sm">{contract.vehicle.plate}</LicensePlate>
                        </Link>
                      ) : (
                        "Ohne Fahrzeug"
                      )}
                    </TableCell>
                    <TableCell className="font-semibold">{contract.product_snapshot.name ?? "Abo"}</TableCell>
                    <TableCell>{formatDeDate(contract.started_at)}</TableCell>
                    <TableCell>{formatDeDate(contract.current_period_end)}</TableCell>
                    <TableCell>
                      <Badge variant={contract.cancel_at ? "warning" : contract.status === "active" ? "paid" : "secondary"}>
                        {contract.cancel_at ? `endet am ${formatDeDate(contract.cancel_at)}` : (STATUS[contract.status] ?? contract.status)}
                      </Badge>
                    </TableCell>
                    <TableCell className="text-right font-semibold tabular-nums">
                      {formatEuro(contract.product_snapshot.price_cents ?? 0)} {every(contract.product_snapshot.interval)}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </TableContainer>
        </DataTable>
      )}
    </div>
  );
}
