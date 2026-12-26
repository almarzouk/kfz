import Link from "next/link";
import { HallMark } from "@werkstattos/ui";
import { DemoCta } from "@/components/landing/demo-cta";
import { LandingHall } from "@/components/landing/landing-hall";
import { ApprovalSample, IntakeSample, ReminderSample } from "@/components/landing/samples";
import { LegalLinks } from "@/components/legal/legal-links";
import { branding } from "@/lib/branding";

export const metadata = {
  title: `${branding.productName}: Werkstattsoftware für Kfz-Betriebe`,
  description:
    "Aufträge, Termine, Kostenvoranschläge, Rechnungen, Fahrzeugannahme und Team einer Kfz-Werkstatt in einer Oberfläche.",
};

const REST = [
  ["Rechnungen", "Festgeschrieben als PDF, mit Zahlungseingang, Mahnung und DATEV-Export."],
  ["Reifenhotel", "Jeder Satz mit Lagerplatz, Profiltiefe und Etikett."],
  ["Lager", "Teilebestand mit Mindestmenge, Verbrauch direkt aus dem Auftrag."],
  ["Stempeluhr", "Kiosk an der Hallentür, Zeiten je Auftrag."],
  ["Kundenportal", "Fahrzeuge, Freigaben und Rechnungen für den Kunden."],
  ["Rollen", "Inhaber, Werkstattleitung, Annahme, Mechanik und Büro sehen, was sie brauchen."],
] as const;

export default function LandingPage() {
  return (
    <div className="flex min-h-screen flex-col">
      <header className="steel on-steel">
        <div className="landing-top">
          <Link href="/" className="beam-brand">
            <HallMark className="beam-mark" />
            <span>
              <b>{branding.productName}</b>
              <small>Software für die Kfz-Werkstatt</small>
            </span>
          </Link>
          <nav aria-label="Seite">
            <a href="#ausprobieren">Ausprobieren</a>
            <Link href="/login">Anmelden</Link>
          </nav>
        </div>
      </header>

      <main className="flex-1">
        <LandingHall />

        <div id="ausprobieren" className="landing-samples">
          <ApprovalSample />
          <ReminderSample />
          <IntakeSample />
        </div>

        <section className="landing-rest" aria-labelledby="rest-title">
          <h2 id="rest-title">Und der Rest vom Betrieb</h2>
          <dl>
            {REST.map(([title, text]) => (
              <div key={title}>
                <dt>{title}</dt>
                <dd>{text}</dd>
              </div>
            ))}
          </dl>
        </section>

        <section className="landing-gate steel on-steel" aria-labelledby="gate-title">
          <div>
            <h2 id="gate-title">Kommen Sie rein</h2>
            <p>
              Die Demo ist der erfundene Kfz-Meisterbetrieb Brandt &amp; Söhne mit rund 100 Kunden und zwei Jahren Aufträgen. Jede
              Nacht wird sie frisch aufgebaut.
            </p>
          </div>
          <DemoCta onSteel />
        </section>
      </main>

      <footer className="landing-foot">
        <p>
          © {new Date().getFullYear()} {branding.productName}. Portfolio-Projekt, alle Personen und Firmen sind erfunden.
        </p>
        <LegalLinks />
      </footer>
    </div>
  );
}
