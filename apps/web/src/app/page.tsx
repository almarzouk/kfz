import Link from "next/link";
import {
  CalendarDays,
  Camera,
  CircleDot,
  ClipboardCheck,
  Clock,
  Eye,
  FileText,
  Package,
  ShieldCheck,
  Smartphone,
  Users,
  Wrench,
} from "lucide-react";
import { AuthProductPreview } from "@/components/layout/auth-shell";
import { DemoCta } from "@/components/landing/demo-cta";
import { LegalLinks } from "@/components/legal/legal-links";
import { branding } from "@/lib/branding";

export const metadata = {
  title: `${branding.productName} – Werkstattsoftware für Kfz-Betriebe`,
  description:
    "Aufträge, Termine, Kostenvoranschläge, Rechnungen, Fahrzeugannahme und Team einer Kfz-Werkstatt in einer Oberfläche.",
};

const FEATURES = [
  {
    icon: Wrench,
    title: "Aufträge und Plantafel",
    text: "Vom Kostenvoranschlag zum Auftrag, mit Arbeitswerten, Teilen und Plantafel für die Bühnen.",
  },
  {
    icon: CalendarDays,
    title: "Termine und Online-Buchung",
    text: "Kalender für Werkstatt und Annahme, Online-Terminbuchung und Erinnerungen per SMS.",
  },
  {
    icon: FileText,
    title: "Angebote und Rechnungen",
    text: "Festgeschriebene Rechnungen als PDF, Zahlungseingänge und DATEV-Export.",
  },
  {
    icon: Camera,
    title: "Fahrzeugannahme",
    text: "Digitale Annahme mit Fotos und Prüfprotokoll, auch am Tablet in der Halle.",
  },
  {
    icon: CircleDot,
    title: "Reifenhotel und Lager",
    text: "Einlagerungen, Lagerplätze und Teilebestand mit Mindestmengen.",
  },
  {
    icon: Users,
    title: "Team und Arbeitszeiten",
    text: "Rollen von Inhaber bis Mechaniker, Stempeluhr am Kiosk und Zeiterfassung.",
  },
  {
    icon: Smartphone,
    title: "Kundenportal",
    text: "Kunden sehen Fahrzeuge, Freigaben und Rechnungen und geben Kostenvoranschläge online frei.",
  },
  {
    icon: Package,
    title: "Wartungsabos",
    text: "Wiederkehrende Leistungen mit SEPA-Export und automatischen Rechnungen.",
  },
] as const;

const TRUST = [
  { icon: ShieldCheck, text: "Mandantenfähig mit Zeilen-Sicherheit in PostgreSQL" },
  { icon: ClipboardCheck, text: "Jede Änderung im Audit-Log" },
  { icon: Clock, text: "Demo-Daten werden jede Nacht zurückgesetzt" },
] as const;

export default function Home() {
  return (
    <div className="flex min-h-screen flex-col bg-white">
      <header className="border-b border-slate-200/70">
        <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-6">
          <Link href="/" className="flex items-center gap-2.5">
            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-500 text-sm font-bold text-white">
              W
            </span>
            <span className="font-bold text-slate-900">{branding.productName}</span>
          </Link>
          <Link
            href="/login"
            className="rounded-lg px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900"
          >
            Anmelden
          </Link>
        </div>
      </header>

      <main className="flex-1">
        <section className="mx-auto grid max-w-6xl items-center gap-10 px-6 py-14 lg:grid-cols-[1fr_1.05fr] lg:py-20">
          <div>
            <p className="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-brand-700">
              <span className="h-1.5 w-1.5 rounded-full bg-brand-500" />
              Für Kfz-Werkstätten in Deutschland
            </p>
            <h1 className="mt-5 text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-5xl">
              {branding.tagline}
            </h1>
            <p className="mt-5 max-w-xl text-lg leading-relaxed text-slate-600">
              {branding.productName} bündelt Aufträge, Termine, Kostenvoranschläge, Rechnungen, Fahrzeugannahme und
              Team einer Werkstatt in einer Oberfläche: im Büro, an der Annahme und in der Halle.
            </p>
            <div className="mt-8">
              <DemoCta />
            </div>
          </div>

          <div className="overflow-hidden rounded-3xl border border-slate-200 [&>div]:flex [&>div]:w-full [&>div]:border-r-0">
            <AuthProductPreview showIntro={false} />
          </div>
        </section>

        <section className="border-y border-slate-200/70 bg-[#f7f8fa]" aria-labelledby="features-title">
          <div className="mx-auto max-w-6xl px-6 py-16">
            <h2 id="features-title" className="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
              Alles, was der Werkstattalltag braucht
            </h2>
            <p className="mt-2 max-w-2xl text-slate-600">
              Eine App für Inhaber, Werkstattleitung, Serviceberatung, Mechanik und Büro, jeweils mit den passenden Rechten.
            </p>
            <ul className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {FEATURES.map(({ icon: Icon, title, text }) => (
                <li key={title} className="rounded-2xl border border-slate-200 bg-white p-5">
                  <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <Icon className="size-5" strokeWidth={1.75} aria-hidden />
                  </span>
                  <h3 className="mt-4 font-semibold text-slate-900">{title}</h3>
                  <p className="mt-1.5 text-sm leading-relaxed text-slate-600">{text}</p>
                </li>
              ))}
            </ul>
          </div>
        </section>

        <section className="mx-auto max-w-6xl px-6 py-16" aria-labelledby="demo-title">
          <div className="rounded-3xl border border-brand-200 bg-brand-50/60 px-6 py-10 text-center sm:px-12">
            <span className="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-white text-brand-700">
              <Eye className="size-5" aria-hidden />
            </span>
            <h2 id="demo-title" className="mt-4 text-2xl font-bold tracking-tight text-slate-900">
              Live-Demo: Kfz-Meisterbetrieb Brandt &amp; Söhne
            </h2>
            <p className="mx-auto mt-2 max-w-2xl text-slate-600">
              Rund 100 erfundene Kunden mit Fahrzeugen, Aufträgen und Rechnungen aus zwei Jahren. Der Demo-Zugang sieht
              alles aus Inhaber-Sicht, kann aber nichts ändern.
            </p>
            <div className="mt-6">
              <DemoCta align="center" />
            </div>
            <ul className="mt-8 flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-slate-600">
              {TRUST.map(({ icon: Icon, text }) => (
                <li key={text} className="flex items-center gap-2">
                  <Icon className="size-4 text-brand-700" aria-hidden />
                  {text}
                </li>
              ))}
            </ul>
          </div>
        </section>
      </main>

      <footer className="border-t border-slate-200/70">
        <div className="mx-auto flex max-w-6xl flex-col gap-2 px-6 py-6 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
          <p>
            © {new Date().getFullYear()} {branding.productName} · Portfolio-Projekt, alle Personen und Firmen sind erfunden.
          </p>
          <LegalLinks className="text-sm text-slate-500" />
        </div>
      </footer>
    </div>
  );
}
