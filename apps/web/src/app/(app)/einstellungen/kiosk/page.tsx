import Link from "next/link";
import { KioskStationSettings } from "@/components/kiosk/kiosk-station-settings";

export default function KioskSettingsPage() {
  return (
    <div className="space-y-4">
      <Link href="/einstellungen" className="text-sm text-brand-700 hover:underline">
        ← Einstellungen
      </Link>
      <KioskStationSettings />
    </div>
  );
}
