"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { Suspense, useEffect, useState, type FormEvent } from "react";
import { Activity, Building2, Eye, LogIn, ScrollText, ShieldCheck } from "lucide-react";
import { Alert, Button, Input, Label } from "@werkstattos/ui";
import { FullPageLoader } from "@/components/full-page-loader";
import { ApiError, request } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { productName } from "@/lib/branding";

/** Only same-app paths are accepted as redirect targets. */
function safeNext(value: string | null): string {
  return value && value.startsWith("/") && !value.startsWith("//") ? value : "/";
}

const highlights = [
  { icon: Building2, title: "Werkstätten verwalten", text: "Tarife, Features und Sperren an einem Ort." },
  { icon: ScrollText, title: "Lückenlos protokolliert", text: "Jede Admin-Aktion landet im Audit-Log." },
  { icon: Activity, title: "Systemstatus im Blick", text: "Datenbank, Queue, Redis und PDF-Dienst." },
];

function LoginForm() {
  const { status, login, demoLogin } = useAuth();
  const router = useRouter();
  const searchParams = useSearchParams();
  const next = safeNext(searchParams.get("next"));

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);
  const [demoEnabled, setDemoEnabled] = useState(false);
  const [demoPending, setDemoPending] = useState(false);

  useEffect(() => {
    let cancelled = false;

    request<{ enabled: boolean }>("/admin/auth/demo-login")
      .then(({ data }) => {
        if (!cancelled) setDemoEnabled(Boolean(data?.enabled));
      })
      .catch(() => undefined);

    return () => {
      cancelled = true;
    };
  }, []);

  async function handleDemoLogin() {
    setDemoPending(true);
    setError(null);

    try {
      await demoLogin();
      router.replace(next);
    } catch (caught) {
      setError(
        caught instanceof ApiError && caught.status === 429
          ? "Zu viele Anmeldeversuche. Bitte warten Sie einen Moment."
          : "Demo-Anmeldung fehlgeschlagen. Bitte versuchen Sie es erneut.",
      );
      setDemoPending(false);
    }
  }

  useEffect(() => {
    if (status === "authenticated") {
      router.replace(next);
    }
  }, [status, next, router]);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setPending(true);
    setError(null);

    try {
      await login(email.trim(), password);
      router.replace(next);
    } catch (caught) {
      if (caught instanceof ApiError && caught.status === 429) {
        setError("Zu viele Anmeldeversuche. Bitte warten Sie einen Moment.");
      } else if (caught instanceof ApiError && caught.status === 422) {
        setError("E-Mail oder Passwort ist falsch.");
      } else {
        setError("Anmeldung fehlgeschlagen. Bitte versuchen Sie es erneut.");
      }
      setPending(false);
    }
  }

  if (status === "loading" || status === "authenticated") {
    return <FullPageLoader />;
  }

  return (
    <div className="flex min-h-screen bg-surface-canvas">
      <div className="relative hidden w-[46%] flex-col justify-between border-r border-slate-200 bg-[#f7f8fa] p-12 lg:flex">
        <div className="flex items-center gap-3">
          <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-500 text-white">
            <ShieldCheck className="h-5 w-5" aria-hidden />
          </div>
          <div>
            <p className="text-sm font-bold text-slate-900">{productName}</p>
            <p className="text-xs text-slate-500">Plattform-Administration</p>
          </div>
        </div>

        <div className="max-w-md">
          <div className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-brand-700">
            <span className="h-1.5 w-1.5 rounded-full bg-brand-500" />
            Nur für Betreiber
          </div>
          <h1 className="mt-4 text-3xl font-bold leading-tight tracking-tight text-slate-900">
            Alle Werkstätten. Ein Überblick.
          </h1>
          <ul className="mt-8 space-y-5">
            {highlights.map(({ icon: Icon, title, text }) => (
              <li key={title} className="flex gap-3.5">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-brand-600">
                  <Icon className="h-[18px] w-[18px]" strokeWidth={1.75} aria-hidden />
                </span>
                <span>
                  <span className="block text-sm font-semibold text-slate-900">{title}</span>
                  <span className="block text-sm text-slate-500">{text}</span>
                </span>
              </li>
            ))}
          </ul>
        </div>

        <p className="text-xs text-slate-400">© {new Date().getFullYear()} {productName}</p>
      </div>

      <div className="flex flex-1 items-center justify-center bg-white px-6 py-12">
        <div className="w-full max-w-[400px]">
          <div className="mb-8 flex items-center gap-3 lg:hidden">
            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-500 text-white">
              <ShieldCheck className="h-5 w-5" aria-hidden />
            </div>
            <span className="font-bold text-slate-900">{productName} Admin</span>
          </div>

          <h2 className="text-[28px] font-bold leading-tight tracking-tight text-slate-900">Anmelden</h2>
          <p className="mt-2 text-[15px] text-slate-500">Melden Sie sich mit Ihrem Plattform-Admin-Zugang an.</p>

          <form className="mt-8 space-y-5" onSubmit={handleSubmit} noValidate>
            {error ? <Alert variant="destructive">{error}</Alert> : null}

            <div className="space-y-2">
              <Label htmlFor="email">E-Mail</Label>
              <Input
                id="email"
                type="email"
                autoComplete="username"
                variant="auth"
                required
                value={email}
                onChange={(event) => setEmail(event.target.value)}
                placeholder="name@firma.de"
              />
            </div>

            <div className="space-y-2">
              <Label htmlFor="password">Passwort</Label>
              <Input
                id="password"
                type="password"
                autoComplete="current-password"
                variant="auth"
                required
                value={password}
                onChange={(event) => setPassword(event.target.value)}
              />
            </div>

            <Button type="submit" size="lg" className="w-full" loading={pending} disabled={!email || !password}>
              Anmelden
            </Button>
          </form>

          {demoEnabled ? (
            <section
              aria-labelledby="demo-login-title"
              className="mt-8 rounded-2xl border border-brand-200 bg-brand-50/60 p-5"
              data-testid="demo-login"
            >
              <h3 id="demo-login-title" className="text-sm font-semibold text-slate-900">
                Demo ausprobieren
              </h3>
              <p className="mt-1 text-sm text-slate-600">
                Ein Klick meldet Sie ohne Passwort mit dem schreibgeschützten Demo-Admin an.
              </p>
              <button
                type="button"
                data-testid="demo-login-admin"
                disabled={demoPending || pending}
                onClick={handleDemoLogin}
                className="mt-4 flex w-full items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-left transition hover:border-brand-300 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:opacity-60"
              >
                <span>
                  <span className="block text-sm font-semibold text-slate-900">Als Plattform-Admin ansehen</span>
                  <span className="block text-xs text-slate-500">Werkstätten, Tarife, Audit-Log, Systemstatus</span>
                </span>
                <LogIn className="h-4 w-4 shrink-0 text-brand-700" aria-hidden />
              </button>
              <p className="mt-3 flex items-center gap-1.5 text-xs text-slate-500">
                <Eye className="h-3.5 w-3.5" aria-hidden />
                Der Demo-Admin kann alles ansehen, aber nichts ändern.
              </p>
            </section>
          ) : null}

          <p className="mt-8 text-xs leading-relaxed text-slate-400">
            Werkstatt-Mitarbeiter melden sich in der Werkstatt-App an, nicht hier.
          </p>
        </div>
      </div>
    </div>
  );
}

export default function LoginPage() {
  return (
    <Suspense fallback={<FullPageLoader />}>
      <LoginForm />
    </Suspense>
  );
}
