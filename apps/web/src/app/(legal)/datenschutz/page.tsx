import { branding } from "@/lib/branding";

export default function DatenschutzPage() {
  return (
    <article className="space-y-4 text-sm leading-relaxed text-slate-700">
      <h1 className="text-2xl font-extrabold tracking-tight text-slate-900">Datenschutz</h1>
      <p>
        {branding.productName} verarbeitet personenbezogene Daten von
        Werkstattmitarbeitenden und Endkunden (Name, Kontaktdaten,
        Fahrzeugdaten, Aufträge, Rechnungen) zur Bereitstellung der Software.
      </p>
      <p>
        Rechtsgrundlage ist Art. 6 Abs. 1 lit. b und f DSGVO. Marketing per
        E-Mail oder SMS erfolgt nur mit Einwilligung. Auskunft, Export und
        Löschung steuern Sie in den Einstellungen bzw. über{" "}
        {branding.supportEmail}.
      </p>
    </article>
  );
}
