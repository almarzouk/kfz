import { branding } from "@/lib/branding";
import { LegalLinks } from "@/components/legal/legal-links";

/** `showIntro={false}` drops the headline block (the landing page has its own). */
export function AuthProductPreview({ showIntro = true }: { showIntro?: boolean } = {}) {
  return (
    <div className="relative hidden h-full w-full flex-col justify-center overflow-hidden border-r border-slate-200 bg-[#f7f8fa] lg:flex lg:w-[52%] xl:w-[55%]">

      <div className="relative mx-auto w-full max-w-[540px] px-10 py-12 xl:px-14">
        {showIntro ? (
        <div className="mb-8 space-y-3">
          <div className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-brand-700">
            <span className="h-1.5 w-1.5 rounded-full bg-brand-500" />
            Für Kfz-Werkstätten in Deutschland
          </div>
          <h1 className="max-w-md text-3xl font-bold leading-tight tracking-tight text-slate-900 xl:text-4xl">
            {branding.tagline}
          </h1>
          <p className="max-w-sm text-base leading-relaxed text-slate-600">
            Aufträge, Termine, Rechnungen und Team — alles in einer modernen
            Oberfläche.
          </p>
        </div>
        ) : null}

        <div className="rounded-2xl border border-slate-200 bg-white p-6">
          <div className="mb-4 flex items-center justify-between">
            <div className="flex items-center gap-2">
              <div className="flex h-8 w-8 items-center justify-center rounded-xl bg-brand-600 text-xs font-bold text-white">
                W
              </div>
              <span className="text-sm font-semibold text-slate-900">
                {branding.productName}
              </span>
            </div>
            <div className="flex gap-1">
              {["Overview", "Aufträge", "Team"].map((tab, i) => (
                <span
                  key={tab}
                  className={
                    i === 0
                      ? "rounded-full bg-brand-600 px-3 py-1 text-[10px] font-medium text-white"
                      : "rounded-full px-3 py-1 text-[10px] font-medium text-slate-500"
                  }
                >
                  {tab}
                </span>
              ))}
            </div>
          </div>

          <div className="mb-4 grid grid-cols-3 gap-2.5">
            {[
              { label: "Umsatz MTD", value: "42.300 €", trend: "+8,1 %" },
              { label: "Offene KVA", value: "7", trend: "3 dringend" },
              { label: "Termine heute", value: "12", trend: "3 offen" },
            ].map((kpi) => (
              <div
                key={kpi.label}
                className="rounded-2xl border border-slate-100 bg-slate-50/80 p-3"
              >
                <p className="text-[10px] font-medium text-slate-500">
                  {kpi.label}
                </p>
                <p className="mt-1 text-sm font-bold tabular-nums text-slate-900">
                  {kpi.value}
                </p>
                <p className="mt-0.5 text-[10px] font-medium text-emerald-600">
                  {kpi.trend}
                </p>
              </div>
            ))}
          </div>

          <div className="rounded-2xl border border-slate-100 bg-slate-50/50 p-4">
            <div className="mb-3 flex items-center justify-between">
              <p className="text-xs font-semibold text-slate-900">
                Cashflow · 6 Monate
              </p>
              <div className="flex gap-1">
                {["1J", "6M", "1M"].map((r, i) => (
                  <span
                    key={r}
                    className={
                      i === 1
                        ? "rounded-md bg-white px-2 py-0.5 text-[10px] font-medium text-slate-900"
                        : "rounded-md px-2 py-0.5 text-[10px] text-slate-400"
                    }
                  >
                    {r}
                  </span>
                ))}
              </div>
            </div>
            <div className="flex h-24 items-end gap-1.5">
              {[38, 52, 45, 68, 58, 72].map((h, i) => (
                <div
                  key={i}
                  className="flex-1 rounded-t-md bg-gradient-to-t from-brand-600 to-brand-400 opacity-90"
                  style={{ height: `${h}%` }}
                />
              ))}
            </div>
          </div>

          <div className="mt-4 space-y-2">
            {[
              "HU — VW Golf · 09:00",
              "KVA wartet — BMW 320d",
              "Abholung — Audi A4 · 14:00",
            ].map((row) => (
              <div
                key={row}
                className="flex items-center justify-between rounded-xl bg-white px-3 py-2 text-[11px] ring-1 ring-slate-100"
              >
                <span className="font-medium text-slate-700">{row}</span>
                <span className="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-700">
                  Heute
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}

export function AuthShell({ children }: { children: React.ReactNode }) {
  return (
    <div className="flex min-h-screen bg-surface-canvas">
      <AuthProductPreview />

      <div className="flex min-h-screen flex-1 flex-col bg-white">
        <header className="flex items-center justify-between px-6 py-5 sm:px-10">
          <div className="flex items-center gap-2.5 lg:hidden">
            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-500 text-sm font-bold text-white">
              W
            </div>
            <span className="font-bold text-slate-900">
              {branding.productName}
            </span>
          </div>
          <div className="ml-auto hidden text-sm text-slate-400 lg:block">
            © {new Date().getFullYear()} {branding.productName}
            {" · "}
            <LegalLinks className="text-sm text-slate-400" />
          </div>
        </header>

        <div className="flex flex-1 items-center justify-center px-6 pb-12 pt-2 sm:px-10 lg:px-16 xl:px-20">
          <div className="w-full max-w-[440px] rounded-2xl border border-slate-200/70 bg-white p-8 lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none">
            {children}
          </div>
        </div>
      </div>
    </div>
  );
}

export function AuthFormHeader({
  title,
  subtitle,
}: {
  title: string;
  subtitle?: string;
}) {
  return (
    <div className="mb-8">
      <h2 className="text-[32px] font-bold leading-tight tracking-tight text-slate-900">
        {title}
      </h2>
      {subtitle ? (
        <p className="mt-2 text-[15px] leading-relaxed text-slate-500">
          {subtitle}
        </p>
      ) : null}
    </div>
  );
}

export function AuthField({
  label,
  htmlFor,
  hint,
  error,
  children,
}: {
  label: string;
  htmlFor: string;
  hint?: React.ReactNode;
  error?: string;
  children: React.ReactNode;
}) {
  return (
    <div className="space-y-2">
      <div className="flex items-center justify-between gap-3">
        <label
          className="text-sm font-medium text-slate-700"
          htmlFor={htmlFor}
        >
          {label}
        </label>
        {hint}
      </div>
      {children}
      {error ? (
        <p className="text-xs text-red-600" role="alert">
          {error}
        </p>
      ) : null}
    </div>
  );
}

export function AuthAlert({
  children,
  variant = "error",
}: {
  children: React.ReactNode;
  variant?: "error" | "success";
}) {
  return (
    <p
      className={
        variant === "error"
          ? "rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 border border-red-100"
          : "rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 border border-emerald-100"
      }
      role="alert"
    >
      {children}
    </p>
  );
}

export function AuthDivider({ label }: { label: string }) {
  return (
    <div className="relative my-6">
      <div className="absolute inset-0 flex items-center">
        <div className="w-full border-t border-slate-200" />
      </div>
      <div className="relative flex justify-center">
        <span className="bg-white px-3 text-xs font-medium uppercase tracking-wide text-slate-400">
          {label}
        </span>
      </div>
    </div>
  );
}

export function AuthLoading() {
  return (
    <div className="flex min-h-screen items-center justify-center bg-surface-canvas">
      <div className="flex flex-col items-center gap-4">
        <div className="h-10 w-10 animate-spin rounded-full border-[3px] border-brand-200 border-t-brand-500" />
        <p className="text-sm text-slate-500">Wird geladen…</p>
      </div>
    </div>
  );
}

/** @deprecated Use AuthFormHeader + plain content — kept for other auth pages during migration */
export function AuthCard({
  title,
  subtitle,
  children,
  footer,
}: {
  title: string;
  subtitle?: string;
  children?: React.ReactNode;
  footer?: React.ReactNode;
}) {
  return (
    <div>
      <AuthFormHeader title={title} subtitle={subtitle} />
      {children}
      {footer ? <div className="mt-6">{footer}</div> : null}
    </div>
  );
}
