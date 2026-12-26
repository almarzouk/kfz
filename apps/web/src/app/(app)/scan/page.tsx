"use client";

import { useState } from "react";
import { Button, Input } from "@werkstattos/ui";
import { apiFetchEnvelope } from "@/lib/api";

export default function ScanPage() {
  const [code, setCode] = useState("");
  const [part, setPart] = useState<{ id: string; name: string; total_qty: number } | null>(null);

  async function lookup() {
    const envelope = await apiFetchEnvelope<{ id: string; name: string; total_qty: number }>(
      `/inventory/scan/${encodeURIComponent(code)}`,
    );
    setPart(envelope.data);
  }

  return (
    <div className="mx-auto max-w-md space-y-4 p-6">
      <h1 className="text-[1.75rem] font-extrabold leading-[1.1] tracking-[-0.02em] text-slate-900 lg:text-[2.125rem]">Scan</h1>
      <Input placeholder="Barcode / SKU" value={code} onChange={(e) => setCode(e.target.value)} />
      <Button onClick={() => void lookup()}>Teil suchen</Button>
      {part ? (
        <div className="rounded-xl border p-4">
          <p className="font-medium">{part.name}</p>
          <p className="text-sm text-slate-600">Bestand: {part.total_qty}</p>
        </div>
      ) : null}
    </div>
  );
}
