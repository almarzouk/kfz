"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { Suspense, useEffect, useState, type FormEvent } from "react";
import { Alert, Button, GateLayout, Input, Label } from "@werkstattos/ui";
import { FullPageLoader } from "@/components/full-page-loader";
import { ApiError, request } from "@/lib/api";
import { useAuth } from "@/lib/auth";
import { productName } from "@/lib/branding";

/** Only same-app paths are accepted as redirect targets. */
function safeNext(value: string | null): string {
  return value && value.startsWith("/") && !value.startsWith("//") ? value : "/";
}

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
    <GateLayout
      name={productName}
      tone="steel"
      footer={
        <span>
          © {new Date().getFullYear()} {productName}
        </span>
      }
    >
      <h1 className="text-[2.5rem] font-black leading-none tracking-[-0.035em] text-slate-900">Plattform-Admin</h1>
      <p className="mt-3 text-base text-slate-600">
        Nur für Betreiber. Mitarbeiter einer Werkstatt melden sich in der Werkstatt-App an.
      </p>

      {demoEnabled ? (
        <>
          <section aria-labelledby="demo-login-title" className="mt-7" data-testid="demo-login">
            <h2 id="demo-login-title" className="mb-3 text-xl font-extrabold tracking-tight text-slate-900">
              Demo ausprobieren
            </h2>
            <button
              type="button"
              data-testid="demo-login-admin"
              disabled={demoPending || pending}
              onClick={handleDemoLogin}
              className="demo-door"
            >
              <b>Als Plattform-Admin ansehen</b>
              <span>Werkstätten, Tarife, Audit-Log, Systemstatus</span>
            </button>
            <p className="mt-3 text-sm text-slate-600">
              Ein Klick ohne Passwort. Der Zugang darf alles ansehen und nichts ändern.
            </p>
          </section>
          <p className="my-7 flex items-center gap-4 text-sm font-semibold text-slate-600">
            <span className="h-0.5 flex-1 bg-slate-200" />
            Mit eigenem Konto
            <span className="h-0.5 flex-1 bg-slate-200" />
          </p>
        </>
      ) : null}

      <form className="mt-7 space-y-5" onSubmit={handleSubmit} noValidate>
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

        <Button
          type="submit"
          size="lg"
          className="w-full bg-slate-900 text-white hover:bg-slate-700"
          loading={pending}
          disabled={!email || !password}
        >
          Anmelden
        </Button>
      </form>
    </GateLayout>
  );
}

export default function LoginPage() {
  return (
    <Suspense fallback={<FullPageLoader />}>
      <LoginForm />
    </Suspense>
  );
}
