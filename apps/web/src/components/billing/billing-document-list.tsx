"use client";

import Link from "next/link";
import {
  Badge,
  DataTable,
  EmptyState,
  PageHeader,
  SkeletonTable,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableIdentityCell,
  TableRow,
  Tabs,
  useUrlState,
} from "@werkstattos/ui";
import { formatBillingCents } from "@/lib/billing/api";
import { formatDeDate } from "@/lib/format-date";
import { useBillingDocuments } from "@/lib/billing/hooks";
import {
  billingStatusLabels,
  billingTypeLabels,
  type BillingDocumentStatus,
  type BillingDocumentType,
} from "@/lib/billing/types";

type BillingDocumentListProps = {
  type: BillingDocumentType;
  basePath: "/rechnungen" | "/angebote";
  title: string;
  description: string;
};

const FILTERS: Record<"/rechnungen" | "/angebote", BillingDocumentStatus[]> = {
  "/rechnungen": ["overdue", "sent", "partially_paid", "paid", "draft"],
  "/angebote": ["sent", "approved", "declined", "draft"],
};

function statusVariant(status: string): "draft" | "paid" | "warning" | "destructive" | "secondary" {
  if (status === "paid") return "paid";
  if (status === "overdue" || status === "declined") return "destructive";
  if (status === "draft") return "draft";
  if (status === "sent") return "warning";

  return "secondary";
}

export function BillingDocumentList({
  type,
  basePath,
  title,
  description,
}: BillingDocumentListProps) {
  const filters = FILTERS[basePath];
  const [status, setStatus] = useUrlState<string>("status", "", ["", ...filters]);
  const { data, isLoading, isError } = useBillingDocuments({
    type,
    per_page: 50,
    status: (status || undefined) as BillingDocumentStatus | undefined,
  });

  return (
    <div className="flex flex-col gap-5">
      <PageHeader
        title={title}
        description={description}
        filters={
          <Tabs
            variant="segmented"
            aria-label="Status"
            activeId={status}
            onChange={setStatus}
            items={[{ id: "", label: "Alle" }, ...filters.map((id) => ({ id, label: billingStatusLabels[id] }))]}
          />
        }
      />

      {isLoading ? (
        <DataTable>
          <div className="px-5 py-8">
            <SkeletonTable rows={6} />
          </div>
        </DataTable>
      ) : isError ? (
        <p className="text-sm text-rose-600">Belege konnten nicht geladen werden.</p>
      ) : !data?.data.length ? (
        <EmptyState
          title={status ? "Nichts mit diesem Status" : "Noch keine Belege"}
          description={
            status
              ? "Unter „Alle“ sehen Sie die übrigen Belege."
              : "Erstellen Sie einen Beleg aus einem Auftrag oder finalisieren Sie einen Entwurf."
          }
        />
      ) : (
        <DataTable>
          <TableContainer>
            <Table>
              <TableHead>
                <TableRow>
                  <TableHeaderCell sortable>Nummer</TableHeaderCell>
                  <TableHeaderCell sortable>Kunde</TableHeaderCell>
                  <TableHeaderCell>Status</TableHeaderCell>
                  <TableHeaderCell sortable>Datum</TableHeaderCell>
                  <TableHeaderCell className="text-right" sortable>
                    Betrag
                  </TableHeaderCell>
                </TableRow>
              </TableHead>
              <TableBody>
                {data.data.map((document) => (
                  <TableRow key={document.id}>
                    <TableCell>
                      <Link
                        href={`${basePath}/${document.id}`}
                        className="block min-w-0"
                      >
                        <TableIdentityCell
                          primary={document.number ?? "Entwurf"}
                          secondary={billingTypeLabels[document.type]}
                        />
                      </Link>
                    </TableCell>
                    <TableCell>
                      <TableIdentityCell
                        primary={document.customer?.display_name ?? "Ohne Kunde"}
                        secondary={document.vehicle?.plate}
                      />
                    </TableCell>
                    <TableCell>
                      <Badge variant={statusVariant(document.status)}>
                        {billingStatusLabels[document.status]}
                      </Badge>
                    </TableCell>
                    <TableCell className="text-slate-600">
                      {formatDeDate(document.issue_date)}
                    </TableCell>
                    <TableCell className="text-right font-semibold tabular-nums text-slate-900">
                      {formatBillingCents(document.totals?.gross_cents ?? 0)}
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </TableContainer>
          {data.meta && data.meta.total > data.data.length ? (
            <p className="px-5 py-3 text-sm font-medium text-slate-600">
              Die neuesten {data.data.length} von {data.meta.total}.
            </p>
          ) : null}
        </DataTable>
      )}
    </div>
  );
}
