import { DatevSettingsForm } from "@/components/settings/datev-settings";

export default function DatevSettingsPage() {
  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <div>
        <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">DATEV-Konten</h1>
        <p className="mt-1 text-sm text-slate-600">
          Berater- und Mandantennummer sowie Kontenzuordnung für den
          Buchungsstapel-Export.
        </p>
      </div>
      <div className="rounded-xl bg-white p-6">
        <DatevSettingsForm />
      </div>
    </div>
  );
}
