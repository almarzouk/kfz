"use client";

import Link from "next/link";
import { useState } from "react";
import { Lock, Unlock, Users } from "lucide-react";
import {
  Badge,
  Button,
  DataTable,
  PageHeader,
  SearchInput,
  Select,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableIdentityCell,
  TablePagination,
  TableRow,
} from "@werkstattos/ui";
import { ErrorState, RefetchBar, TableEmpty, TableSkeleton } from "@/components/states";
import { UserStatusBadge } from "@/components/status-badges";
import { UserLockDialog } from "@/components/user-lock-dialog";
import { qs } from "@/lib/api";
import { formatNumber, formatRelative } from "@/lib/format";
import { roleLabel } from "@/lib/labels";
import type { AdminUser, PageMeta } from "@/lib/types";
import { useApi, useDebounced } from "@/lib/use-api";

export default function UsersPage() {
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(25);
  const [lockUser, setLockUser] = useState<AdminUser | null>(null);
  const debouncedSearch = useDebounced(search);

  const { data, meta, error, loading, reload } = useApi<AdminUser[], PageMeta>(
    `/admin/users${qs({ search: debouncedSearch, status, page, per_page: perPage })}`,
  );

  return (
    <div className="space-y-6">
      <PageHeader
        title="Benutzer"
        description={
          meta ? `${formatNumber(meta.total)} Werkstatt-Nutzer über alle Mandanten` : "Werkstatt-Nutzer über alle Mandanten"
        }
      />

      {error && !data ? (
        <ErrorState error={error} onRetry={reload} />
      ) : (
        <DataTable
          filters={
            <>
              <SearchInput
                className="w-full sm:w-72"
                placeholder="Name oder E-Mail suchen…"
                aria-label="Nutzer suchen"
                value={search}
                onChange={(event) => {
                  setSearch(event.target.value);
                  setPage(1);
                }}
              />
              <div className="w-full sm:w-44">
                <Select
                  aria-label="Status filtern"
                  className="h-10 px-3.5"
                  value={status}
                  onChange={(event) => {
                    setStatus(event.target.value);
                    setPage(1);
                  }}
                >
                  <option value="">Alle Status</option>
                  <option value="active">Aktiv</option>
                  <option value="locked">Gesperrt</option>
                </Select>
              </div>
            </>
          }
          footer={
            meta && meta.total > 0 ? (
              <TablePagination
                page={meta.current_page}
                perPage={meta.per_page}
                total={meta.total}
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
              icon={<Users className="h-7 w-7" aria-hidden />}
              title="Keine Nutzer gefunden"
              description={debouncedSearch || status ? "Passen Sie Suche oder Filter an." : undefined}
            />
          ) : (
            <TableContainer>
              <Table>
                <TableHead>
                  <tr>
                    <TableHeaderCell>Name</TableHeaderCell>
                    <TableHeaderCell>Werkstatt</TableHeaderCell>
                    <TableHeaderCell>Rolle</TableHeaderCell>
                    <TableHeaderCell>Status</TableHeaderCell>
                    <TableHeaderCell>Letzte Anmeldung</TableHeaderCell>
                    <TableHeaderCell className="text-right">Aktion</TableHeaderCell>
                  </tr>
                </TableHead>
                <TableBody>
                  {data.map((user) => (
                    <TableRow key={user.id}>
                      <TableCell className="py-3">
                        <TableIdentityCell
                          primary={
                            <>
                              {user.name}
                              {user.is_demo ? (
                                <Badge variant="info" shape="rounded" className="ml-2">
                                  Demo
                                </Badge>
                              ) : null}
                            </>
                          }
                          secondary={user.email}
                        />
                      </TableCell>
                      <TableCell className="py-3">
                        {user.company ? (
                          <Link
                            href={`/werkstaetten/${user.company.id}`}
                            className="text-slate-700 hover:text-brand-700 hover:underline"
                          >
                            {user.company.name}
                          </Link>
                        ) : (
                          "–"
                        )}
                        {user.company?.is_suspended ? (
                          <Badge variant="destructive" shape="rounded" className="ml-2">
                            gesperrt
                          </Badge>
                        ) : null}
                      </TableCell>
                      <TableCell className="py-3">{user.roles.map(roleLabel).join(", ") || "–"}</TableCell>
                      <TableCell className="py-3">
                        <UserStatusBadge locked={user.is_locked} />
                      </TableCell>
                      <TableCell className="py-3 text-slate-500">{formatRelative(user.last_login_at)}</TableCell>
                      <TableCell className="py-3 text-right">
                        <Button size="sm" variant="outline" onClick={() => setLockUser(user)}>
                          {user.is_locked ? (
                            <Unlock className="h-3.5 w-3.5" aria-hidden />
                          ) : (
                            <Lock className="h-3.5 w-3.5" aria-hidden />
                          )}
                          {user.is_locked ? "Entsperren" : "Sperren"}
                        </Button>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </TableContainer>
          )}
        </DataTable>
      )}

      <UserLockDialog user={lockUser} onClose={() => setLockUser(null)} onDone={reload} />
    </div>
  );
}
