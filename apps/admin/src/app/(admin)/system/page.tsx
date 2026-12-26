"use client";

import { type ReactNode } from "react";
import {
  AlertTriangle,
  Archive,
  CheckCircle2,
  Clock,
  Database,
  FileText,
  HardDrive,
  HelpCircle,
  Layers,
  RefreshCw,
  Server,
  XCircle,
} from "lucide-react";
import { Button, Card, cn, PageHeader } from "@werkstattos/ui";
import { ErrorState, KpiSkeleton } from "@/components/states";
import { formatBytes, formatDateTime, formatNumber, formatPercent, formatRelative } from "@/lib/format";
import type { ProbeStatus, SystemHealth } from "@/lib/types";
import { useApi } from "@/lib/use-api";

const statusMeta: Record<ProbeStatus, { label: string; icon: typeof CheckCircle2; className: string }> = {
  ok: { label: "OK", icon: CheckCircle2, className: "bg-emerald-50 text-emerald-700" },
  warning: { label: "Warnung", icon: AlertTriangle, className: "bg-amber-50 text-amber-700" },
  error: { label: "Fehler", icon: XCircle, className: "bg-rose-50 text-rose-700" },
  unknown: { label: "Unbekannt", icon: HelpCircle, className: "bg-slate-100 text-slate-600" },
  unavailable: { label: "Nicht verfügbar", icon: HelpCircle, className: "bg-slate-100 text-slate-600" },
};

function StatusPill({ status }: { status: ProbeStatus }) {
  const meta = statusMeta[status] ?? statusMeta.unknown;
  const Icon = meta.icon;

  return (
    <span className={cn("inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-medium", meta.className)}>
      <Icon className="h-3.5 w-3.5" aria-hidden />
      {meta.label}
    </span>
  );
}

function ProbeCard({
  title,
  icon,
  status,
  children,
}: {
  title: string;
  icon: ReactNode;
  status: ProbeStatus;
  children: ReactNode;
}) {
  return (
    <Card className="p-5">
      <div className="flex items-start justify-between gap-3">
        <div className="flex items-center gap-3">
          <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500">{icon}</span>
          <h2 className="text-sm font-semibold text-slate-900">{title}</h2>
        </div>
        <StatusPill status={status} />
      </div>
      <dl className="mt-4 space-y-2 text-sm">{children}</dl>
    </Card>
  );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div className="flex items-start justify-between gap-4">
      <dt className="text-slate-500">{label}</dt>
      <dd className="min-w-0 break-words text-right font-medium tabular-nums text-slate-800">{children}</dd>
    </div>
  );
}

function Message({ text }: { text?: string }) {
  return text ? <p className="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-[13px] text-rose-700">{text}</p> : null;
}

export default function SystemPage() {
  const { data, error, loading, reload } = useApi<SystemHealth>("/admin/system-health");

  const probes: ProbeStatus[] = data
    ? [data.database.status, data.redis.status, data.queue.status, data.gotenberg.status, data.disk.status]
    : [];
  const problems = probes.filter((status) => status === "error").length;
  const warnings = probes.filter((status) => status === "warning").length;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Systemstatus"
        description={data ? `Geprüft ${formatDateTime(data.checked_at)}` : "Zustand der Plattform-Dienste"}
        actions={
          <Button variant="outline" onClick={reload} loading={loading && Boolean(data)}>
            {!loading ? <RefreshCw className="h-4 w-4" aria-hidden /> : null}
            Neu prüfen
          </Button>
        }
      />

      {error && !data ? <ErrorState error={error} onRetry={reload} /> : null}
      {!data && !error ? <KpiSkeleton count={6} /> : null}

      {data ? (
        <>
          <div
            className={cn(
              "flex items-center gap-3 rounded-xl border px-4 py-3 text-sm",
              problems > 0
                ? "border-rose-200 bg-rose-50 text-rose-800"
                : warnings > 0
                  ? "border-amber-200 bg-amber-50 text-amber-800"
                  : "border-emerald-200 bg-emerald-50 text-emerald-800",
            )}
            role="status"
          >
            {problems > 0 ? (
              <XCircle className="h-5 w-5" aria-hidden />
            ) : warnings > 0 ? (
              <AlertTriangle className="h-5 w-5" aria-hidden />
            ) : (
              <CheckCircle2 className="h-5 w-5" aria-hidden />
            )}
            <span className="font-medium">
              {problems > 0
                ? `${problems} ${problems === 1 ? "Dienst meldet" : "Dienste melden"} einen Fehler`
                : warnings > 0
                  ? `${warnings} ${warnings === 1 ? "Warnung" : "Warnungen"}`
                  : "Alle Dienste laufen normal"}
            </span>
            <span className="ml-auto hidden text-[13px] opacity-80 sm:inline">
              {data.app.environment} · PHP {data.app.php_version} · Laravel {data.app.laravel_version}
            </span>
          </div>

          <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            <ProbeCard title="Datenbank" icon={<Database className="h-[18px] w-[18px]" aria-hidden />} status={data.database.status}>
              <Row label="Verbindung">{data.database.status === "ok" ? "erreichbar" : "nicht erreichbar"}</Row>
              <Row label="Treiber">{data.database.driver ?? "–"}</Row>
              <Row label="Größe">{formatBytes(data.database.size_bytes)}</Row>
              <Row label="Antwortzeit">{data.database.latency_ms !== undefined ? `${data.database.latency_ms} ms` : "–"}</Row>
              <Message text={data.database.message} />
            </ProbeCard>

            <ProbeCard title="Redis" icon={<Server className="h-[18px] w-[18px]" aria-hidden />} status={data.redis.status}>
              <Row label="Verbindung">{data.redis.status === "ok" ? "erreichbar" : "nicht erreichbar"}</Row>
              <Row label="Antwortzeit">{data.redis.latency_ms !== undefined ? `${data.redis.latency_ms} ms` : "–"}</Row>
              <Message text={data.redis.message} />
            </ProbeCard>

            <ProbeCard title="Queue" icon={<Layers className="h-[18px] w-[18px]" aria-hidden />} status={data.queue.status}>
              <Row label="Verbindung">{data.queue.connection}</Row>
              <Row label="Wartende Jobs">{formatNumber(data.queue.size)}</Row>
              <Row label="Fehlgeschlagene Jobs">
                <span className={data.queue.failed_jobs ? "text-rose-600" : undefined}>{formatNumber(data.queue.failed_jobs)}</span>
              </Row>
              <Message text={data.queue.message} />
            </ProbeCard>

            <ProbeCard title="Scheduler" icon={<Clock className="h-[18px] w-[18px]" aria-hidden />} status={data.scheduler.status}>
              <Row label="Letzter Herzschlag">
                {data.scheduler.last_heartbeat_at ? formatRelative(data.scheduler.last_heartbeat_at) : "keiner"}
              </Row>
              <Row label="Erwartet">jede Minute</Row>
              <Message text={data.scheduler.message} />
            </ProbeCard>

            <ProbeCard title="Gotenberg (PDF)" icon={<FileText className="h-[18px] w-[18px]" aria-hidden />} status={data.gotenberg.status}>
              <Row label="Erreichbar">{data.gotenberg.status === "ok" ? "ja" : "nein"}</Row>
              <Row label="HTTP-Status">{data.gotenberg.http_status ?? "–"}</Row>
              <Row label="Antwortzeit">{data.gotenberg.latency_ms !== undefined ? `${data.gotenberg.latency_ms} ms` : "–"}</Row>
              <Message text={data.gotenberg.message} />
            </ProbeCard>

            <ProbeCard title="Speicherplatz" icon={<HardDrive className="h-[18px] w-[18px]" aria-hidden />} status={data.disk.status}>
              <Row label="Frei">{formatBytes(data.disk.free_bytes)}</Row>
              <Row label="Gesamt">{formatBytes(data.disk.total_bytes)}</Row>
              <Row label="Belegt">{formatPercent(data.disk.used_percent)}</Row>
              {data.disk.used_percent !== null ? (
                <div className="mt-1 h-2 overflow-hidden rounded-full bg-slate-100">
                  <div
                    className={cn("h-full rounded-full", data.disk.used_percent >= 90 ? "bg-rose-500" : "bg-brand-500")}
                    style={{ width: `${Math.min(100, data.disk.used_percent)}%` }}
                  />
                </div>
              ) : null}
            </ProbeCard>

            <ProbeCard title="Letztes Backup" icon={<Archive className="h-[18px] w-[18px]" aria-hidden />} status={data.backup.status}>
              {data.backup.last_backup_at ? (
                <>
                  <Row label="Zeitpunkt">{formatDateTime(data.backup.last_backup_at)}</Row>
                  <Row label="Alter">{formatRelative(data.backup.last_backup_at)}</Row>
                </>
              ) : (
                <p className="text-sm text-slate-500">
                  Nicht verfügbar: Backups laufen auf dem Host. Über <code className="text-[13px]">KFZ_BACKUP_STATUS_FILE</code>{" "}
                  kann eine Statusdatei eingebunden werden.
                </p>
              )}
            </ProbeCard>
          </div>
        </>
      ) : null}
    </div>
  );
}
