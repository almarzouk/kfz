import { GateLayout } from "@werkstattos/ui";
import { LegalLinks } from "@/components/legal/legal-links";
import { branding } from "@/lib/branding";

export function AuthShell({ children }: { children: React.ReactNode }) {
  return (
    <GateLayout
      name={branding.productName}
      footer={
        <>
          <span>
            © {new Date().getFullYear()} {branding.productName}
          </span>
          <LegalLinks />
        </>
      }
    >
      {children}
    </GateLayout>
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
    <div className="mb-7">
      <h1 className="text-[2.5rem] font-black leading-none tracking-[-0.035em] text-slate-900">{title}</h1>
      {subtitle ? (
        <p className="mt-3 text-base leading-relaxed text-slate-600">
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
        <p className="text-[13px] text-red-600" role="alert">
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
    <div className="my-7 flex items-center gap-4 text-sm font-semibold text-slate-600">
      <span className="h-0.5 flex-1 bg-slate-200" />
      {label}
      <span className="h-0.5 flex-1 bg-slate-200" />
    </div>
  );
}

export function AuthLoading() {
  return (
    <div className="flex min-h-screen items-center justify-center bg-surface-canvas">
      <p className="text-base font-semibold text-slate-600">Wird geladen…</p>
    </div>
  );
}

/** Header, content and footer of the short auth pages (forgot, reset, invite). */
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
