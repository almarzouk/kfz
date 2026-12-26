"use client";

import Link from "next/link";
import { useParams } from "next/navigation";
import { useState } from "react";
import { ChevronLeft, Ban, CreditCard, Lock, PlayCircle, RotateCcw, Unlock } from "lucide-react";
import {
  Alert,
  Badge,
  Button,
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
  Label,
  Select,
  Skeleton,
  Switch,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableHeaderCell,
  TableIdentityCell,
  TableRow,
  Textarea,
} from "@werkstattos/ui";
import { AuditTable } from "@/components/audit-table";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { ErrorState, KpiSkeleton } from "@/components/states";
import { PlanBadge, UserStatusBadge, WorkshopStatusBadge } from "@/components/status-badges";
import { UserLockDialog } from "@/components/user-lock-dialog";
import { ApiError, request } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { formatCents, formatDate, formatNumber, formatRelative } from "@/lib/format";
import { billingStatusLabels, featureSourceLabels, roleLabel } from "@/lib/labels";
import type { AdminUser, FeatureState, Plan, WorkshopDetail } from "@/lib/types";
import { useApi } from "@/lib/use-api";

type DialogState = "suspend" | "reactivate" | "plan" | null;

export default function WorkshopDetailPage() {
  const params = useParams<{ id: string }>();
  const { admin } = useAuth();
  const { data: workshop, error, loading, reload } = useApi<WorkshopDetail>(`/admin/workshops/${params.id}`);
  const { data: plans } = useApi<Plan[]>("/admin/plans");

  const [dialog, setDialog] = useState<DialogState>(null);
  const [reason, setReason] = useState("");
  const [planKey, setPlanKey] = useState("");
  const [lockUser, setLockUser] = useState<AdminUser | null>(null);

  if (error && !workshop) {
    return (
      <div className="space-y-6">
        <BackLink />
        <ErrorState
          error={error.status === 404 ? new Error("Diese Werkstatt existiert nicht (mehr).") : error}
          onRetry={error.status === 404 ? undefined : reload}
        />
      </div>
    );
  }

  if (!workshop) {
    return (
      <div className="space-y-6" aria-busy={loading}>
        <BackLink />
        <Skeleton className="h-9 w-72" />
        <KpiSkeleton count={5} />
        <Skeleton className="h-64 w-full" />
      </div>
    );
  }

  const selectedPlan = plans?.find((plan) => plan.key === planKey);

  return (
    <div className="space-y-6">
      <BackLink />

      <div className="flex flex-wrap items-start justify-between gap-4">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-2.5">
            <h1 className="text-2xl font-extrabold tracking-tight text-slate-900 lg:text-2xl">{workshop.name}</h1>
            <WorkshopStatusBadge status={workshop.billing_status} isSuspended={workshop.is_suspended} />
          </div>
          <p className="mt-1 text-sm text-slate-500">
            {workshop.slug} · registriert am {formatDate(workshop.created_at)}
          </p>
        </div>
        <div className="flex flex-wrap gap-2">
          <Button
            variant="outline"
            onClick={() => {
              setPlanKey(workshop.plan?.key ?? "");
              setDialog("plan");
            }}
          >
            <CreditCard className="h-4 w-4" aria-hidden />
            Tarif ändern
          </Button>
          {workshop.is_suspended ? (
            <Button variant="success" onClick={() => setDialog("reactivate")}>
              <PlayCircle className="h-4 w-4" aria-hidden />
              Reaktivieren
            </Button>
          ) : (
            <Button
              variant="destructive"
              onClick={() => {
                setReason("");
                setDialog("suspend");
              }}
            >
              <Ban className="h-4 w-4" aria-hidden />
              Sperren
            </Button>
          )}
        </div>
      </div>

      {workshop.is_suspended ? (
        <Alert variant="destructive" icon={<Lock className="h-4 w-4" aria-hidden />} title="Werkstatt ist gesperrt">
          Seit {formatDate(workshop.suspended_at)}: Anmeldung, Werkstatt-API und Kundenportal sind blockiert.
        </Alert>
      ) : null}

      <div className="grid grid-cols-2 gap-3 md:grid-cols-5">
        <CountTile label="Nutzer" value={workshop.counts.users} />
        <CountTile label="Kunden" value={workshop.counts.customers} />
        <CountTile label="Fahrzeuge" value={workshop.counts.vehicles} />
        <CountTile label="Aufträge" value={workshop.counts.work_orders} />
        <CountTile label="Rechnungen" value={workshop.counts.invoices} />
      </div>

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        <Card>
          <CardHeader>
            <CardTitle>Stammdaten</CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="space-y-3 text-sm">
              <InfoRow label="Firmierung" value={workshop.legal_name ?? workshop.name} />
              <InfoRow label="E-Mail" value={workshop.email} />
              <InfoRow label="Telefon" value={workshop.phone} />
              <InfoRow label="Anschrift" value={formatAddress(workshop.address)} />
              <InfoRow label="Onboarding" value={workshop.onboarded_at ? `abgeschlossen ${formatDate(workshop.onboarded_at)}` : "offen"} />
            </dl>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Abonnement</CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="space-y-3 text-sm">
              <InfoRow label="Tarif" value={<PlanBadge plan={workshop.plan} />} />
              <InfoRow label="Abrechnungsstatus" value={billingStatusLabels[workshop.billing_status] ?? workshop.billing_status} />
              <InfoRow
                label="Zahlungsintervall"
                value={workshop.billing_cycle === "yearly" ? "jährlich" : workshop.billing_cycle === "monthly" ? "monatlich" : null}
              />
              <InfoRow label="Testphase bis" value={workshop.trial_ends_at ? formatDate(workshop.trial_ends_at) : null} />
              <InfoRow label="Stripe-Abo" value={workshop.has_stripe_subscription ? "verknüpft" : "keins"} />
            </dl>
          </CardContent>
        </Card>

        <FeaturesCard workshop={workshop} onChanged={reload} readOnly={Boolean(admin?.is_demo)} />
      </div>

      <Card className="overflow-hidden">
        <CardHeader>
          <CardTitle>Nutzer</CardTitle>
          <CardDescription>{formatNumber(workshop.users.length)} Mitarbeiterkonten dieser Werkstatt</CardDescription>
        </CardHeader>
        {workshop.users.length === 0 ? (
          <CardContent>
            <p className="text-sm text-slate-500">Diese Werkstatt hat noch keine Nutzer.</p>
          </CardContent>
        ) : (
          <TableContainer className="border-t border-slate-100">
            <Table>
              <TableHead>
                <tr>
                  <TableHeaderCell>Name</TableHeaderCell>
                  <TableHeaderCell>Rolle</TableHeaderCell>
                  <TableHeaderCell>Status</TableHeaderCell>
                  <TableHeaderCell>Letzte Anmeldung</TableHeaderCell>
                  <TableHeaderCell className="text-right">Aktion</TableHeaderCell>
                </tr>
              </TableHead>
              <TableBody>
                {workshop.users.map((user) => (
                  <TableRow key={user.id}>
                    <TableCell className="py-3">
                      <TableIdentityCell
                        primary={
                          <>
                            {user.name}
                            {user.is_demo ? (
                              <Badge variant="info" className="ml-2">
                                Demo
                              </Badge>
                            ) : null}
                          </>
                        }
                        secondary={user.email}
                      />
                    </TableCell>
                    <TableCell className="py-3">{user.roles.map(roleLabel).join(", ") || "–"}</TableCell>
                    <TableCell className="py-3">
                      <UserStatusBadge locked={user.is_locked} />
                    </TableCell>
                    <TableCell className="py-3 text-slate-500">{formatRelative(user.last_login_at)}</TableCell>
                    <TableCell className="py-3 text-right">
                      <Button size="sm" variant="outline" onClick={() => setLockUser(user)}>
                        {user.is_locked ? <Unlock className="h-3.5 w-3.5" aria-hidden /> : <Lock className="h-3.5 w-3.5" aria-hidden />}
                        {user.is_locked ? "Entsperren" : "Sperren"}
                      </Button>
                    </TableCell>
                  </TableRow>
                ))}
              </TableBody>
            </Table>
          </TableContainer>
        )}
      </Card>

      <Card className="overflow-hidden">
        <CardHeader className="flex-row items-center justify-between">
          <div className="space-y-1">
            <CardTitle>Letzte Aktivitäten</CardTitle>
            <CardDescription>Die 10 jüngsten Audit-Einträge dieser Werkstatt</CardDescription>
          </div>
          <Link
            href={`/audit-log?company_id=${workshop.id}`}
            className="text-sm font-medium text-brand-700 hover:text-brand-800"
          >
            Alle anzeigen
          </Link>
        </CardHeader>
        {workshop.recent_audit.length === 0 ? (
          <CardContent>
            <p className="text-sm text-slate-500">Noch keine Audit-Einträge.</p>
          </CardContent>
        ) : (
          <div className="border-t border-slate-100">
            <AuditTable entries={workshop.recent_audit} showWorkshop={false} />
          </div>
        )}
      </Card>

      <ConfirmDialog
        open={dialog === "suspend"}
        title="Werkstatt sperren?"
        description={workshop.name}
        confirmLabel="Werkstatt sperren"
        tone="destructive"
        onClose={() => setDialog(null)}
        onConfirm={async () => {
          await request(`/admin/workshops/${workshop.id}/suspend`, {
            method: "POST",
            body: { reason: reason.trim() || null },
          });
          reload();
        }}
      >
        <p>
          Alle {formatNumber(workshop.counts.users)} Nutzer werden sofort abgemeldet bzw. abgewiesen; auch das
          Kundenportal ist gesperrt. Daten bleiben vollständig erhalten.
        </p>
        <div>
          <Label htmlFor="suspend-reason" hint="Wird im Audit-Log gespeichert.">
            Grund (optional)
          </Label>
          <Textarea
            id="suspend-reason"
            rows={3}
            className="mt-2"
            value={reason}
            maxLength={500}
            onChange={(event) => setReason(event.target.value)}
            placeholder="z. B. Zahlung seit 30 Tagen offen"
          />
        </div>
      </ConfirmDialog>

      <ConfirmDialog
        open={dialog === "reactivate"}
        title="Werkstatt reaktivieren?"
        description={workshop.name}
        confirmLabel="Reaktivieren"
        onClose={() => setDialog(null)}
        onConfirm={async () => {
          await request(`/admin/workshops/${workshop.id}/reactivate`, { method: "POST" });
          reload();
        }}
      >
        <p>Anmeldung, Werkstatt-API und Kundenportal sind danach wieder freigegeben.</p>
      </ConfirmDialog>

      <ConfirmDialog
        open={dialog === "plan"}
        title="Tarif ändern"
        description={workshop.name}
        confirmLabel="Tarif übernehmen"
        confirmDisabled={!planKey || planKey === workshop.plan?.key}
        onClose={() => setDialog(null)}
        onConfirm={async () => {
          await request(`/admin/workshops/${workshop.id}/plan`, { method: "PATCH", body: { plan_key: planKey } });
          reload();
        }}
      >
        <div>
          <Label htmlFor="plan-select">Neuer Tarif</Label>
          <Select id="plan-select" className="mt-2" value={planKey} onChange={(event) => setPlanKey(event.target.value)}>
            <option value="" disabled>
              Tarif wählen…
            </option>
            {plans?.map((plan) => (
              <option key={plan.key} value={plan.key}>
                {plan.name} · {formatCents(plan.price_monthly_cents)} / Monat
              </option>
            ))}
          </Select>
        </div>
        <p>
          Die enthaltenen Features richten sich sofort nach dem neuen Tarif. Stripe wird dabei nicht belastet oder
          geändert.
          {selectedPlan && workshop.plan && selectedPlan.key !== workshop.plan.key
            ? ` Wechsel von ${workshop.plan.name} zu ${selectedPlan.name}.`
            : ""}
        </p>
      </ConfirmDialog>

      <UserLockDialog user={lockUser} onClose={() => setLockUser(null)} onDone={reload} />
    </div>
  );
}

function BackLink() {
  return (
    <Link href="/werkstaetten" className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800">
      <ChevronLeft className="h-4 w-4" aria-hidden />
      Alle Werkstätten
    </Link>
  );
}

function CountTile({ label, value }: { label: string; value: number }) {
  return (
    <Card className="px-4 py-3">
      <p className="text-2xl font-extrabold tracking-tight tabular-nums text-slate-900">{formatNumber(value)}</p>
      <p className="text-[13px] font-medium text-slate-500">{label}</p>
    </Card>
  );
}

function InfoRow({ label, value }: { label: string; value: React.ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4">
      <dt className="shrink-0 text-slate-500">{label}</dt>
      <dd className="min-w-0 text-right font-medium text-slate-800">{value || <span className="text-slate-400">–</span>}</dd>
    </div>
  );
}

function formatAddress(address: WorkshopDetail["address"]): string | null {
  if (!address) return null;
  const line = [address.street, [address.postal_code, address.city].filter(Boolean).join(" ")].filter(Boolean).join(", ");

  return line || null;
}

function FeaturesCard({
  workshop,
  onChanged,
  readOnly,
}: {
  workshop: WorkshopDetail;
  onChanged: () => void;
  readOnly: boolean;
}) {
  const [pending, setPending] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  async function update(feature: FeatureState, enabled: boolean | null) {
    setPending(feature.key);
    setError(null);

    try {
      await request(`/admin/workshops/${workshop.id}/features/${feature.key}`, { method: "PATCH", body: { enabled } });
      onChanged();
    } catch (caught) {
      if (!(caught instanceof ApiError && caught.demoMode)) {
        setError(caught instanceof Error ? caught.message : "Änderung fehlgeschlagen.");
      }
    } finally {
      setPending(null);
    }
  }

  return (
    <Card className="flex flex-col md:col-span-2 xl:col-span-1">
      <CardHeader>
        <CardTitle>Features</CardTitle>
        <CardDescription>Overrides gelten nur für diese Werkstatt.</CardDescription>
      </CardHeader>
      <CardContent className="min-h-0 flex-1">
        {error ? (
          <Alert variant="destructive" className="mb-3">
            {error}
          </Alert>
        ) : null}
        <ul tabIndex={0} aria-label="Features" className="max-h-[340px] divide-y divide-slate-100 overflow-y-auto pr-1">
          {workshop.features.map((feature) => {
            const disabled = readOnly || pending !== null || feature.locked || (!feature.enabled && !feature.can_toggle);

            return (
              <li key={feature.key} className="flex items-center justify-between gap-3 py-2.5">
                <div className="min-w-0">
                  <p className="truncate text-sm font-medium text-slate-800" title={feature.description}>
                    {feature.label}
                  </p>
                  <p className="text-[13px] text-slate-400">
                    {featureSourceLabels[feature.source] ?? feature.source}
                    {!feature.enabled && !feature.can_toggle && feature.required_plan
                      ? ` · ab Tarif ${feature.required_plan}`
                      : ""}
                  </p>
                </div>
                <div className="flex shrink-0 items-center gap-1.5">
                  {feature.has_override && !readOnly ? (
                    <button
                      type="button"
                      onClick={() => update(feature, null)}
                      disabled={pending !== null}
                      className="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:opacity-50"
                      title="Override entfernen (Tarif-Standard)"
                      aria-label={`Override für ${feature.label} entfernen`}
                    >
                      <RotateCcw className="h-3.5 w-3.5" aria-hidden />
                    </button>
                  ) : null}
                  <Switch
                    id={`feature-${feature.key}`}
                    aria-label={feature.label}
                    checked={feature.enabled}
                    disabled={disabled}
                    className={disabled ? "cursor-not-allowed opacity-60" : undefined}
                    onChange={() => update(feature, !feature.enabled)}
                  />
                </div>
              </li>
            );
          })}
        </ul>
      </CardContent>
    </Card>
  );
}
