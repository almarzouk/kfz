"use client";

import { Suspense } from "react";
import { AnnahmeWizard } from "@/components/annahme/annahme-wizard";

export default function AnnahmePage() {
  return (
    <Suspense fallback={<p className="px-4 py-8 text-sm text-slate-500">Lade Annahme…</p>}>
      <AnnahmeWizard />
    </Suspense>
  );
}
