import { branding } from "@/lib/branding";

export default function AgbPage() {
  return (
    <article className="space-y-4 text-sm leading-relaxed text-slate-700">
      <h1 className="text-2xl font-extrabold tracking-tight text-slate-900">
        Nutzungsbedingungen
      </h1>
      <p>
        Die Nutzung von {branding.productName} unterliegt diesen Bedingungen.
        Mit der Registrierung oder Anmeldung akzeptieren Sie die Verarbeitung
        von Werkstatt-, Kunden- und Fahrzeugdaten zur Vertragserfüllung.
      </p>
      <p>
        Rechnungen, Angebote und digitale Annahmeprotokolle sind
        Geschäftsunterlagen. Änderungen an finalisierten Belegen erfolgen nur
        über Storno oder Gutschrift.
      </p>
      <p>
        Fragen:{" "}
        <a className="text-brand-700 underline" href={`mailto:${branding.supportEmail}`}>
          {branding.supportEmail}
        </a>
      </p>
    </article>
  );
}
