"use client";

import Link from "next/link";
import { useDemoLogin } from "@/components/auth/demo-login";

/**
 * Buttons of the start page. The demo button only appears when the API offers
 * the one-click login; otherwise only "Anmelden" is shown.
 */
export function DemoCta({ onSteel = false }: { onSteel?: boolean }) {
  const { status, mutation, error, start } = useDemoLogin();
  const demoEnabled = Boolean(status.data?.enabled);

  return (
    <div className="cta" data-steel={onSteel || undefined}>
      <div className="cta-row">
        {demoEnabled ? (
          <button type="button" data-testid="landing-demo-login" onClick={start} disabled={mutation.isPending} className="cta-main">
            {mutation.isPending ? "Das Tor geht auf" : "Demo als Inhaber öffnen"}
          </button>
        ) : null}
        <Link href="/login" data-testid="landing-login" className={demoEnabled ? "cta-second" : "cta-main"}>
          Anmelden
        </Link>
      </div>
      {demoEnabled ? <p>Ein Klick, kein Passwort. Alles ansehen, nichts kaputt machen.</p> : null}
      {error ? (
        <p role="alert" className="cta-error">
          {error}
        </p>
      ) : null}
    </div>
  );
}
