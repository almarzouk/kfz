import Link from "next/link";
import { DatevSettingsForm } from "@/components/settings/datev-settings";

export default function DatevSettingsPage() {
  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <Link
        href="/einstellungen"
        className="text-sm text-brand-700 hover:underline"
      >
        ← Einstellungen
      </Link>
      <div>
        <h1 className="text-xl font-semibold text-slate-900">DATEV-Konten</h1>
        <p className="mt-1 text-sm text-slate-600">
          Berater- und Mandantennummer sowie Kontenzuordnung für den
          Buchungsstapel-Export.
        </p>
      </div>
      <div className="rounded-xl border border-slate-200 bg-white p-6">
        <DatevSettingsForm />
      </div>
    </div>
  );
}
