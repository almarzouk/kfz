"use client";

import { useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import {
  Button,
  Input,
  SignaturePad,
  VehicleDamageMap,
  type DamageMarker,
} from "@werkstattos/ui";
import { compressImageFile } from "@/lib/work-orders/compress-image";
import { uploadWorkOrderMedia } from "@/lib/work-orders/api";
import { useInviteCustomerToPortal } from "@/lib/portal/hooks";
import { useCustomer } from "@/lib/crm/hooks";
import { completeInspectionReport, openInspectionPdf, updateInspectionReport } from "@/lib/inspections/api";
import {
  useCreateInspectionReport,
} from "@/lib/inspections/hooks";
import {
  CHECKLIST_FIELDS,
  PHOTO_SLOTS,
  WARNING_LIGHT_OPTIONS,
} from "@/lib/inspections/types";
import { useVehicle, useVehicles } from "@/lib/vehicles/hooks";
import { useWorkOrder } from "@/lib/work-orders/hooks";
import {
  ANNAHME_STEPS,
  nextAnnahmeStep,
  previousAnnahmeStep,
  useAnnahmeDraftStore,
  type AnnahmeStep,
} from "@/stores/annahme-draft";

const STEP_LABELS: Record<AnnahmeStep, string> = {
  identify: "Fahrzeug",
  contact: "Kontakt",
  mileage: "Zustand",
  photos: "Fotos",
  damage: "Schäden",
  checklist: "Checkliste",
  extras: "Extras",
  signature: "Unterschrift",
  done: "Fertig",
};

function dataUrlToFile(dataUrl: string, fileName: string): File {
  const [header, base64] = dataUrl.split(",");
  const mime = header?.match(/data:(.*?);/)?.[1] ?? "image/jpeg";
  const binary = atob(base64 ?? "");
  const bytes = new Uint8Array(binary.length);

  for (let index = 0; index < binary.length; index += 1) {
    bytes[index] = binary.charCodeAt(index);
  }

  return new File([bytes], fileName, { type: mime });
}

type AnnahmeCompletionResult = {
  reportId: string;
  vehiclePlate: string;
  workOrderId: string | null;
};

export function AnnahmeWizard() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const [plateSearch, setPlateSearch] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [pdfError, setPdfError] = useState<string | null>(null);
  const [openingPdf, setOpeningPdf] = useState(false);
  const [completionResult, setCompletionResult] = useState<AnnahmeCompletionResult | null>(null);
  const [sendPortalInvite, setSendPortalInvite] = useState(false);

  const draft = useAnnahmeDraftStore();
  const createReport = useCreateInspectionReport();
  const portalInvite = useInviteCustomerToPortal(draft.customerId ?? "");

  const vehicleIdParam = searchParams.get("vehicle_id") ?? undefined;
  const customerIdParam = searchParams.get("customer_id") ?? undefined;
  const workOrderIdParam = searchParams.get("work_order_id") ?? undefined;

  const { data: prefilledVehicle } = useVehicle(vehicleIdParam ?? "");
  const { data: prefilledOrder } = useWorkOrder(workOrderIdParam ?? "");
  const resolvedCustomerId =
    customerIdParam ??
    prefilledVehicle?.customer_id ??
    prefilledOrder?.customer?.id ??
    "";
  const { data: prefilledCustomer } = useCustomer(resolvedCustomerId);
  const { data: vehicleSearch } = useVehicles({
    q: plateSearch.length >= 2 ? plateSearch : undefined,
    per_page: 8,
  });

  const activeSteps = useMemo(
    () => ANNAHME_STEPS.filter((step) => step !== "done"),
    [],
  );

  useEffect(() => {
    const clearCompletedDraft = () => {
      if (useAnnahmeDraftStore.getState().step === "done") {
        useAnnahmeDraftStore.getState().reset();
      }
    };

    if (useAnnahmeDraftStore.persist.hasHydrated()) {
      clearCompletedDraft();
    }

    return useAnnahmeDraftStore.persist.onFinishHydration(clearCompletedDraft);
  }, []);

  const prefillIdentity = useMemo(() => {
    if (draft.step !== "identify" || draft.vehicleId) {
      return null;
    }

    const vehicle = prefilledOrder?.vehicle ?? prefilledVehicle;
    const customerId =
      resolvedCustomerId ||
      prefilledOrder?.customer?.id ||
      (vehicle && "customer_id" in vehicle ? vehicle.customer_id : "");

    if (!vehicle?.id || !customerId) {
      return null;
    }

    const vehiclePlate = vehicle.plate ?? "";
    const customerName =
      prefilledCustomer?.display_name ??
      prefilledOrder?.customer?.display_name ??
      (vehicle && "customer_display_name" in vehicle ? vehicle.customer_display_name : null) ??
      vehiclePlate;

    return {
      customerId,
      vehicleId: vehicle.id,
      vehiclePlate,
      customerName,
      customerEmail: prefilledCustomer?.email ?? "",
      customerPhone: prefilledCustomer?.phone ?? prefilledCustomer?.mobile ?? "",
      workOrderId: prefilledOrder?.id ?? workOrderIdParam ?? null,
      entrySource: workOrderIdParam
        ? ("order" as const)
        : vehicleIdParam
          ? ("vehicle" as const)
          : ("manual" as const),
    };
  }, [
    draft.step,
    draft.vehicleId,
    prefilledCustomer,
    prefilledOrder,
    prefilledVehicle,
    resolvedCustomerId,
    vehicleIdParam,
    workOrderIdParam,
  ]);

  // Prefill the plate search once per prefilled vehicle (state adjusted during
  // render instead of inside an effect).
  const [prefilledPlateVehicleId, setPrefilledPlateVehicleId] = useState<string | null>(null);
  if (prefillIdentity && prefilledPlateVehicleId !== prefillIdentity.vehicleId) {
    setPrefilledPlateVehicleId(prefillIdentity.vehicleId);
    setPlateSearch(prefillIdentity.vehiclePlate);
  }

  // The draft lives in an external (zustand) store, so syncing it stays an effect.
  const { setIdentity } = draft;
  useEffect(() => {
    if (prefillIdentity) {
      setIdentity(prefillIdentity);
    }
  }, [prefillIdentity, setIdentity]);

  async function ensureReport(): Promise<string> {
    if (draft.reportId) {
      return draft.reportId;
    }

    if (!draft.customerId || !draft.vehicleId) {
      throw new Error("Bitte zuerst Fahrzeug und Kunde wählen.");
    }

    const report = await createReport.mutateAsync({
      customer_id: draft.customerId,
      vehicle_id: draft.vehicleId,
      work_order_id: draft.workOrderId,
      mileage_km: draft.mileageKm ? Number(draft.mileageKm) : null,
      fuel_level: draft.fuelLevel,
      warning_lights: draft.warningLights,
      damages: draft.damages,
      checklist: draft.checklist,
      valuables_confirmed: draft.valuablesConfirmed,
      wishes: draft.wishes || null,
    });

    draft.setReportId(report.id);

    return report.id;
  }

  async function syncDraft() {
    const reportId = await ensureReport();

    await updateInspectionReport(reportId, {
      work_order_id: draft.workOrderId,
      mileage_km: draft.mileageKm ? Number(draft.mileageKm) : null,
      fuel_level: draft.fuelLevel,
      warning_lights: draft.warningLights,
      damages: draft.damages,
      checklist: draft.checklist,
      valuables_confirmed: draft.valuablesConfirmed,
      wishes: draft.wishes || null,
      signature_data: draft.signatureData,
    });

    return reportId;
  }

  async function uploadCapturedPhotos(workOrderId: string) {
    for (const photo of draft.photos) {
      const file = dataUrlToFile(photo.previewUrl, photo.fileName);
      const compressed = await compressImageFile(file);
      await uploadWorkOrderMedia(workOrderId, compressed, {
        kind: "before",
        caption: PHOTO_SLOTS.find((slot) => slot.id === photo.slotId)?.label ?? "Rundgang",
        shareWithCustomer: true,
      });
    }
  }

  async function handleNext() {
    setError(null);

    try {
      if (draft.step === "identify") {
        if (!draft.vehicleId || !draft.customerId) {
          setError("Bitte ein Fahrzeug auswählen.");
          return;
        }
      }

      if (draft.step === "mileage") {
        if (!draft.mileageKm || Number(draft.mileageKm) < 0) {
          setError("Bitte einen gültigen Kilometerstand eingeben.");
          return;
        }
      }

      if (draft.step === "signature") {
        if (!draft.signatureData) {
          setError("Bitte Unterschrift erfassen.");
          return;
        }

        setSubmitting(true);
        const reportId = await syncDraft();
        const completed = await completeInspectionReport(reportId);

        if (completed.work_order_id && draft.photos.length > 0) {
          await uploadCapturedPhotos(completed.work_order_id);
        }

        if (sendPortalInvite && draft.customerId && draft.customerEmail) {
          await portalInvite.mutateAsync();
        }

        setCompletionResult({
          reportId: completed.id,
          vehiclePlate: draft.vehiclePlate,
          workOrderId: completed.work_order_id ?? draft.workOrderId ?? null,
        });
        draft.reset();
        return;
      }

      if (draft.step !== "identify") {
        await syncDraft();
      } else {
        await ensureReport();
      }

      draft.setStep(nextAnnahmeStep(draft.step));
    } catch (nextError) {
      setError(nextError instanceof Error ? nextError.message : "Speichern fehlgeschlagen.");
    } finally {
      setSubmitting(false);
    }
  }

  function handleBack() {
    setError(null);
    draft.setStep(previousAnnahmeStep(draft.step));
  }

  function selectVehicle(option: {
    id: string;
    plate: string;
    customer_id: string;
    customer_display_name?: string | null;
  }) {
    draft.setIdentity({
      customerId: option.customer_id,
      vehicleId: option.id,
      vehiclePlate: option.plate,
      customerName: option.customer_display_name ?? option.plate,
      entrySource: "manual",
    });
    setPlateSearch(option.plate);
  }

  async function handlePhotoCapture(slotId: string, file: File) {
    const compressed = await compressImageFile(file);
    const previewUrl = await new Promise<string>((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result));
      reader.onerror = () => reject(new Error("Foto konnte nicht gelesen werden."));
      reader.readAsDataURL(compressed);
    });

    draft.setPhoto(slotId, previewUrl, compressed.name);
  }

  async function handleOpenPdf() {
    if (!completionResult?.reportId) {
      return;
    }

    setPdfError(null);
    setOpeningPdf(true);

    try {
      await openInspectionPdf(completionResult.reportId);
    } catch {
      setPdfError("PDF konnte nicht geöffnet werden.");
    } finally {
      setOpeningPdf(false);
    }
  }

  if (completionResult) {
    return (
      <div className="mx-auto flex min-h-[70vh] w-full max-w-2xl flex-col items-center justify-center gap-4 px-4 py-10 text-center">
        <div className="rounded-full bg-emerald-100 px-4 py-2 text-sm font-semibold text-emerald-700">
          Annahme abgeschlossen
        </div>
        <h1 className="text-2xl font-semibold text-slate-900">Protokoll erstellt</h1>
        <p className="text-sm text-slate-600">
          {completionResult.vehiclePlate} · PDF wurde gespeichert und per E-Mail versendet (falls hinterlegt).
        </p>
        {pdfError ? (
          <p className="text-sm text-rose-600">{pdfError}</p>
        ) : null}
        <div className="flex flex-wrap justify-center gap-2">
          <Button className="min-h-11" disabled={openingPdf} onClick={() => void handleOpenPdf()}>
            {openingPdf ? "PDF wird geladen…" : "PDF öffnen"}
          </Button>
          {completionResult.workOrderId ? (
            <Link
              href={`/auftraege/${completionResult.workOrderId}`}
              className="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700"
            >
              Zum Auftrag
            </Link>
          ) : null}
          <Button
            variant="outline"
            className="min-h-11"
            onClick={() => {
              setCompletionResult(null);
              draft.reset();
              router.push("/annahme");
            }}
          >
            Neue Annahme
          </Button>
        </div>
      </div>
    );
  }

  return (
    <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 px-4 py-4 pb-28 md:py-6">
      <div>
        <p className="text-xs font-semibold uppercase tracking-wide text-brand-600">Dialogannahme</p>
        <h1 className="text-2xl font-semibold text-slate-900">Fahrzeug annehmen</h1>
        {draft.vehiclePlate ? (
          <p className="mt-1 text-sm text-slate-600">
            {draft.vehiclePlate}
            {draft.customerName ? ` · ${draft.customerName}` : ""}
          </p>
        ) : null}
      </div>

      <div className="flex gap-1 overflow-x-auto pb-1">
        {activeSteps.map((step) => (
          <span
            key={step}
            className={`whitespace-nowrap rounded-lg px-3 py-2 text-xs font-medium ${
              draft.step === step ? "bg-brand-600 text-white" : "bg-slate-100 text-slate-600"
            }`}
          >
            {STEP_LABELS[step]}
          </span>
        ))}
      </div>

      {error ? (
        <div className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
          {error}
        </div>
      ) : null}

      <div className="rounded-xl border border-slate-200 bg-white p-4 md:p-6">
        {draft.step === "identify" ? (
          <div className="space-y-4">
            <label className="block text-sm font-medium text-slate-700">
              Kennzeichen suchen
              <Input
                className="mt-1.5 min-h-11"
                placeholder="z. B. EM-A 1234"
                value={plateSearch}
                onChange={(event) => setPlateSearch(event.target.value)}
              />
            </label>
            <div className="space-y-2">
              {(vehicleSearch?.data ?? []).map((vehicle) => (
                <button
                  key={vehicle.id}
                  type="button"
                  onClick={() => selectVehicle(vehicle)}
                  className={`flex min-h-11 w-full items-center justify-between rounded-lg border px-3 py-2 text-left text-sm ${
                    draft.vehicleId === vehicle.id
                      ? "border-brand-400 bg-brand-50"
                      : "border-slate-200 hover:bg-slate-50"
                  }`}
                >
                  <span className="font-medium text-slate-900">{vehicle.plate}</span>
                  <span className="text-slate-500">{vehicle.customer_display_name ?? "—"}</span>
                </button>
              ))}
            </div>
          </div>
        ) : null}

        {draft.step === "contact" ? (
          <div className="grid gap-4">
            <label className="block text-sm font-medium text-slate-700">
              E-Mail
              <Input
                className="mt-1.5 min-h-11"
                type="email"
                value={draft.customerEmail}
                onChange={(event) => draft.setContact(event.target.value, draft.customerPhone)}
              />
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Telefon
              <Input
                className="mt-1.5 min-h-11"
                value={draft.customerPhone}
                onChange={(event) => draft.setContact(draft.customerEmail, event.target.value)}
              />
            </label>
            {draft.customerEmail ? (
              <label className="flex items-center gap-2 text-sm text-slate-700">
                <input
                  type="checkbox"
                  checked={sendPortalInvite}
                  onChange={(event) => setSendPortalInvite(event.target.checked)}
                />
                Kundenportal-Einladung per E-Mail senden
              </label>
            ) : null}
          </div>
        ) : null}

        {draft.step === "mileage" ? (
          <div className="space-y-5">
            <label className="block text-sm font-medium text-slate-700">
              Kilometerstand
              <Input
                className="mt-1.5 min-h-11"
                inputMode="numeric"
                value={draft.mileageKm}
                onChange={(event) => draft.setMileageKm(event.target.value)}
              />
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Tank / Ladung ({draft.fuelLevel}%)
              <input
                type="range"
                min={0}
                max={100}
                value={draft.fuelLevel}
                onChange={(event) => draft.setFuelLevel(Number(event.target.value))}
                className="mt-3 h-11 w-full"
              />
            </label>
            <div>
              <p className="text-sm font-medium text-slate-700">Warnleuchten</p>
              <div className="mt-2 grid grid-cols-2 gap-2">
                {WARNING_LIGHT_OPTIONS.map((option) => {
                  const active = draft.warningLights.includes(option.id);

                  return (
                    <button
                      key={option.id}
                      type="button"
                      onClick={() => draft.toggleWarningLight(option.id)}
                      className={`min-h-11 rounded-lg border px-3 py-2 text-sm font-medium ${
                        active
                          ? "border-amber-400 bg-amber-50 text-amber-800"
                          : "border-slate-200 bg-white text-slate-600"
                      }`}
                    >
                      {option.label}
                    </button>
                  );
                })}
              </div>
            </div>
          </div>
        ) : null}

        {draft.step === "photos" ? (
          <div className="grid gap-3 sm:grid-cols-2">
            {PHOTO_SLOTS.map((slot) => {
              const photo = draft.photos.find((item) => item.slotId === slot.id);

              return (
                <label
                  key={slot.id}
                  className="flex min-h-28 cursor-pointer flex-col justify-between rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3"
                >
                  <span className="text-sm font-medium text-slate-700">{slot.label}</span>
                  {photo ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={photo.previewUrl}
                      alt={slot.label}
                      className="mt-2 h-20 w-full rounded-lg object-cover"
                    />
                  ) : (
                    <span className="mt-2 text-xs text-slate-500">Foto aufnehmen</span>
                  )}
                  <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    className="sr-only"
                    onChange={(event) => {
                      const file = event.target.files?.[0];

                      if (file) {
                        void handlePhotoCapture(slot.id, file);
                      }
                    }}
                  />
                </label>
              );
            })}
          </div>
        ) : null}

        {draft.step === "damage" ? (
          <VehicleDamageMap
            markers={draft.damages}
            onChange={(damages: DamageMarker[]) => draft.setDamages(damages)}
          />
        ) : null}

        {draft.step === "checklist" ? (
          <div className="grid gap-3 sm:grid-cols-2">
            {CHECKLIST_FIELDS.map((field) => (
              <label key={field.id} className="block text-sm font-medium text-slate-700">
                {field.label}
                <Input
                  className="mt-1.5 min-h-11"
                  value={draft.checklist[field.id] ?? ""}
                  onChange={(event) => draft.setChecklistField(field.id, event.target.value)}
                />
              </label>
            ))}
          </div>
        ) : null}

        {draft.step === "extras" ? (
          <div className="space-y-4">
            <label className="flex min-h-11 items-center gap-3 text-sm font-medium text-slate-700">
              <input
                type="checkbox"
                className="h-5 w-5 rounded border-slate-300"
                checked={draft.valuablesConfirmed}
                onChange={(event) => draft.setValuablesConfirmed(event.target.checked)}
              />
              Wertsachen entfernt bestätigt
            </label>
            <label className="block text-sm font-medium text-slate-700">
              Kundenwünsche / Symptome
              <textarea
                className="mt-1.5 min-h-28 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm"
                value={draft.wishes}
                onChange={(event) => draft.setWishes(event.target.value)}
              />
            </label>
          </div>
        ) : null}

        {draft.step === "signature" ? (
          <div className="space-y-4">
            <p className="text-sm text-slate-600">
              Der Kunde bestätigt dokumentierte Vorschäden und erteilt den Auftrag gemäß den
              Werkstatt-AGB.
            </p>
            <SignaturePad value={draft.signatureData} onChange={draft.setSignatureData} />
          </div>
        ) : null}
      </div>

      <div className="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur md:static md:border-0 md:bg-transparent md:px-0 md:py-0">
        <div className="mx-auto flex max-w-3xl gap-2">
          <Button
            type="button"
            variant="secondary"
            className="min-h-11 flex-1"
            disabled={draft.step === "identify" || submitting}
            onClick={handleBack}
          >
            Zurück
          </Button>
          <Button
            type="button"
            className="min-h-11 flex-[2]"
            disabled={submitting}
            onClick={() => void handleNext()}
          >
            {draft.step === "signature" ? "Abschließen" : "Weiter"}
          </Button>
        </div>
      </div>
    </div>
  );
}
