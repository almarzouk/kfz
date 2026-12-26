"use client";

import Link from "next/link";
import { useState } from "react";
import { MessageSquare, RefreshCw } from "lucide-react";
import {
  Badge,
  Button,
  DataTable,
  PageHeader,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TablePagination,
  TableRow,
} from "@werkstattos/ui";
import { ErrorState, RefetchBar, TableEmpty, TableSkeleton } from "@/components/states";
import { qs } from "@/lib/api";
import { formatDateTime, formatNumber } from "@/lib/format";
import type { SmsMessage, SmsMeta } from "@/lib/types";
import { useApi } from "@/lib/use-api";

export default function SmsOutboxPage() {
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(50);
  const { data, meta, error, loading, reload } = useApi<SmsMessage[], SmsMeta>(
    `/admin/sms-outbox${qs({ page, per_page: perPage })}`,
  );

  return (
    <div className="space-y-6">
      <PageHeader
        title="SMS-Outbox (Demo)"
        description="SMS, die im Demo-Betrieb nicht versendet, sondern nur protokolliert werden"
        actions={
          <Button variant="outline" onClick={reload} loading={loading && Boolean(data)}>
            {!loading ? <RefreshCw className="h-4 w-4" aria-hidden /> : null}
            Aktualisieren
          </Button>
        }
      />

      {error && !data ? (
        <ErrorState error={error} onRetry={reload} />
      ) : (
        <DataTable
          footer={
            meta && meta.available && meta.total > 0 ? (
              <TablePagination
                page={meta.current_page}
                perPage={meta.per_page}
                total={meta.total}
                perPageOptions={[25, 50, 100]}
                onPageChange={setPage}
                onPerPageChange={(value) => {
                  setPerPage(value);
                  setPage(1);
                }}
              />
            ) : null
          }
        >
          <RefetchBar active={loading && Boolean(data)} />
          {!data ? (
            <TableSkeleton />
          ) : data.length === 0 ? (
            <TableEmpty
              icon={<MessageSquare className="h-7 w-7" aria-hidden />}
              title={meta?.available ? "Keine SMS in der Outbox" : "Keine Demo-SMS-Outbox vorhanden"}
              description={
                meta?.available
                  ? "Sobald im Demo-Betrieb SMS ausgelöst werden, erscheinen sie hier."
                  : "Auf diesem System gibt es (noch) keine Outbox-Tabelle für Demo-SMS. Die Ansicht füllt sich automatisch, sobald sie existiert."
              }
            />
          ) : (
            <TableContainer>
              <Table>
                <TableHead>
                  <tr>
                    <TableHeaderCell>Zeitpunkt</TableHeaderCell>
                    <TableHeaderCell>Werkstatt</TableHeaderCell>
                    <TableHeaderCell>Empfänger</TableHeaderCell>
                    <TableHeaderCell>Nachricht</TableHeaderCell>
                    <TableHeaderCell>Status</TableHeaderCell>
                  </tr>
                </TableHead>
                <TableBody>
                  {data.map((message, index) => (
                    <TableRow key={message.id ?? index}>
                      <TableCell className="py-3 align-top tabular-nums text-slate-500">
                        {formatDateTime(message.created_at)}
                      </TableCell>
                      <TableCell className="py-3 align-top">
                        {message.company_id ? (
                          <Link
                            href={`/werkstaetten/${message.company_id}`}
                            className="text-slate-700 hover:text-brand-700 hover:underline"
                          >
                            {message.company_name ?? "Werkstatt"}
                          </Link>
                        ) : (
                          "–"
                        )}
                      </TableCell>
                      <TableCell className="py-3 align-top tabular-nums text-[13px]">{message.recipient ?? "–"}</TableCell>
                      <TableCell className="max-w-md whitespace-normal py-3 align-top text-slate-700">
                        {message.body ?? "–"}
                      </TableCell>
                      <TableCell className="py-3 align-top">
                        {message.status ? <Badge variant="secondary">{message.status}</Badge> : "–"}
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </TableContainer>
          )}
        </DataTable>
      )}

      {meta?.available && meta.table ? (
        <p className="text-[13px] text-slate-400">
          Quelle: Tabelle <code>{meta.table}</code> · {formatNumber(meta.total)} Einträge
        </p>
      ) : null}
    </div>
  );
}
