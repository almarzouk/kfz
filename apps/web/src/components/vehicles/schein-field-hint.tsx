type ScheinFieldHintProps = {
  plate?: string;
  hsn?: string;
  tsn?: string;
};

function displayPlate(plate?: string): string {
  const trimmed = plate?.trim().toUpperCase() ?? "";

  return trimmed || "XX-YY 123";
}

function displayHsn(hsn?: string): string {
  const trimmed = hsn?.trim() ?? "";

  return trimmed || "····";
}

function displayTsn(tsn?: string): string {
  const trimmed = tsn?.trim().toUpperCase() ?? "";

  return trimmed || "···";
}

function GermanLicensePlate({ plate }: { plate: string }) {
  const hasValue = Boolean(plate?.trim());
  const display = displayPlate(plate);

  return (
    <div className="flex justify-center">
      <div
        className="inline-flex overflow-hidden rounded-md border-2 border-slate-900 bg-white"
        aria-label={hasValue ? `Kennzeichen ${display}` : "Kennzeichen Vorschau"}
      >
        <div className="flex w-11 shrink-0 flex-col items-center justify-center bg-[#003399] px-1 py-2 text-white">
          <div className="flex h-5 w-5 items-center justify-center rounded-full border border-yellow-300 bg-[#003399]">
            <span className="text-[8px] font-bold leading-none">D</span>
          </div>
          <span className="mt-1 text-[7px] font-medium tracking-wider opacity-90">EU</span>
        </div>
        <div className="flex min-w-[200px] items-center justify-center bg-gradient-to-b from-white to-slate-50 px-5 py-2.5">
          <span
            className={`font-mono text-2xl font-bold tracking-[0.2em] ${
              hasValue ? "text-slate-900" : "text-slate-300"
            }`}
          >
            {display}
          </span>
        </div>
      </div>
    </div>
  );
}

export function ScheinFieldHint({ plate = "", hsn = "", tsn = "" }: ScheinFieldHintProps) {
  const hasHsn = Boolean(hsn.trim());
  const hasTsn = Boolean(tsn.trim());

  return (
    <div className="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
      <div>
        <p className="text-center text-xs font-semibold uppercase tracking-wide text-slate-500">
          Kennzeichen
        </p>
        <div className="mt-3">
          <GermanLicensePlate plate={plate} />
        </div>
      </div>

      <div className="border-t border-slate-200 pt-4">
        <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">
          Fahrzeugschein — Felder 2.1 / 2.2
        </p>
        <div className="mt-3 grid gap-3 sm:grid-cols-[120px_1fr]">
          <div className="rounded-lg border border-dashed border-brand-300 bg-white p-3 text-center transition-colors">
            <p className="text-[10px] font-medium text-slate-500">2.1 HSN</p>
            <p
              className={`mt-1 font-mono text-lg font-semibold transition-colors ${
                hasHsn ? "text-brand-700" : "text-slate-300"
              }`}
            >
              {displayHsn(hsn)}
            </p>
          </div>
          <div className="rounded-lg border border-slate-200 bg-white p-3 transition-colors">
            <p className="text-[10px] font-medium text-slate-500">2.2 TSN</p>
            <p
              className={`mt-1 font-mono text-lg font-semibold transition-colors ${
                hasTsn ? "text-slate-900" : "text-slate-300"
              }`}
            >
              {displayTsn(tsn)}
            </p>
            <p className="mt-2 text-xs text-slate-500">
              HSN (2.1) erkennt die Marke. TSN (2.2) ergänzt das Modell, wenn der Typ hinterlegt ist.
            </p>
          </div>
        </div>
      </div>
    </div>
  );
}
