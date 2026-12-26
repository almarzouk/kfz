import { branding } from "@/lib/branding";

export default function ImpressumPage() {
  return (
    <article className="space-y-4 text-sm leading-relaxed text-slate-700">
      <h1 className="text-2xl font-extrabold tracking-tight text-slate-900">Impressum</h1>
      <p>Angaben gemäß § 5 TMG</p>
      <p>
        {branding.productName}
        <br />
        Betreiberadresse und Handelsregister folgen vor dem öffentlichen
        Betrieb.
      </p>
      <p>
        Kontakt:{" "}
        <a className="text-brand-700 underline" href={`mailto:${branding.supportEmail}`}>
          {branding.supportEmail}
        </a>
      </p>
    </article>
  );
}
