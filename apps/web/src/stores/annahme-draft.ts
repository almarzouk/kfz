"use client";

import { create } from "zustand";
import { persist } from "zustand/middleware";
import type { DamageMarker } from "@werkstattos/ui";

export const ANNAHME_STEPS = [
  "identify",
  "contact",
  "mileage",
  "photos",
  "damage",
  "checklist",
  "extras",
  "signature",
  "done",
] as const;

export type AnnahmeStep = (typeof ANNAHME_STEPS)[number];

export type PhotoDraft = {
  slotId: string;
  previewUrl: string;
  fileName: string;
};

type AnnahmeDraftState = {
  reportId: string | null;
  step: AnnahmeStep;
  customerId: string | null;
  vehicleId: string | null;
  workOrderId: string | null;
  vehiclePlate: string;
  customerName: string;
  customerEmail: string;
  customerPhone: string;
  mileageKm: string;
  fuelLevel: number;
  warningLights: string[];
  damages: DamageMarker[];
  checklist: Record<string, string>;
  valuablesConfirmed: boolean;
  wishes: string;
  signatureData: string | null;
  photos: PhotoDraft[];
  entrySource: "manual" | "vehicle" | "order" | "scan";
  setStep: (step: AnnahmeStep) => void;
  setIdentity: (payload: {
    customerId: string;
    vehicleId: string;
    vehiclePlate: string;
    customerName: string;
    customerEmail?: string;
    customerPhone?: string;
    workOrderId?: string | null;
    entrySource?: AnnahmeDraftState["entrySource"];
  }) => void;
  setReportId: (reportId: string) => void;
  setContact: (email: string, phone: string) => void;
  setMileageKm: (value: string) => void;
  setFuelLevel: (value: number) => void;
  toggleWarningLight: (id: string) => void;
  setDamages: (damages: DamageMarker[]) => void;
  setChecklistField: (id: string, value: string) => void;
  setValuablesConfirmed: (value: boolean) => void;
  setWishes: (value: string) => void;
  setSignatureData: (value: string | null) => void;
  setPhoto: (slotId: string, previewUrl: string, fileName: string) => void;
  reset: () => void;
};

const initialState = {
  reportId: null,
  step: "identify" as AnnahmeStep,
  customerId: null,
  vehicleId: null,
  workOrderId: null,
  vehiclePlate: "",
  customerName: "",
  customerEmail: "",
  customerPhone: "",
  mileageKm: "",
  fuelLevel: 50,
  warningLights: [] as string[],
  damages: [] as DamageMarker[],
  checklist: {} as Record<string, string>,
  valuablesConfirmed: false,
  wishes: "",
  signatureData: null as string | null,
  photos: [] as PhotoDraft[],
  entrySource: "manual" as const,
};

export const useAnnahmeDraftStore = create<AnnahmeDraftState>()(
  persist(
    (set, get) => ({
      ...initialState,
      setStep: (step) => set({ step }),
      setIdentity: (payload) =>
        set({
          customerId: payload.customerId,
          vehicleId: payload.vehicleId,
          vehiclePlate: payload.vehiclePlate,
          customerName: payload.customerName,
          customerEmail: payload.customerEmail ?? get().customerEmail,
          customerPhone: payload.customerPhone ?? get().customerPhone,
          workOrderId: payload.workOrderId ?? null,
          entrySource: payload.entrySource ?? get().entrySource,
        }),
      setReportId: (reportId) => set({ reportId }),
      setContact: (customerEmail, customerPhone) => set({ customerEmail, customerPhone }),
      setMileageKm: (mileageKm) => set({ mileageKm }),
      setFuelLevel: (fuelLevel) => set({ fuelLevel }),
      toggleWarningLight: (id) =>
        set((state) => ({
          warningLights: state.warningLights.includes(id)
            ? state.warningLights.filter((item) => item !== id)
            : [...state.warningLights, id],
        })),
      setDamages: (damages) => set({ damages }),
      setChecklistField: (id, value) =>
        set((state) => ({
          checklist: { ...state.checklist, [id]: value },
        })),
      setValuablesConfirmed: (valuablesConfirmed) => set({ valuablesConfirmed }),
      setWishes: (wishes) => set({ wishes }),
      setSignatureData: (signatureData) => set({ signatureData }),
      setPhoto: (slotId, previewUrl, fileName) =>
        set((state) => ({
          photos: [
            ...state.photos.filter((photo) => photo.slotId !== slotId),
            { slotId, previewUrl, fileName },
          ],
        })),
      reset: () => set({ ...initialState }),
    }),
    {
      name: "annahme-draft-v1",
      partialize: (state) => {
        if (state.step === "done") {
          return { ...initialState };
        }

        return {
          reportId: state.reportId,
          step: state.step,
          customerId: state.customerId,
          vehicleId: state.vehicleId,
          workOrderId: state.workOrderId,
          vehiclePlate: state.vehiclePlate,
          customerName: state.customerName,
          customerEmail: state.customerEmail,
          customerPhone: state.customerPhone,
          mileageKm: state.mileageKm,
          fuelLevel: state.fuelLevel,
          warningLights: state.warningLights,
          damages: state.damages,
          checklist: state.checklist,
          valuablesConfirmed: state.valuablesConfirmed,
          wishes: state.wishes,
          signatureData: state.signatureData,
          photos: state.photos,
          entrySource: state.entrySource,
        };
      },
      onRehydrateStorage: () => (state) => {
        if (state?.step === "done") {
          state.reset();
        }
      },
    },
  ),
);

export function annahmeStepIndex(step: AnnahmeStep): number {
  return ANNAHME_STEPS.indexOf(step);
}

export function nextAnnahmeStep(step: AnnahmeStep): AnnahmeStep {
  const index = annahmeStepIndex(step);

  return ANNAHME_STEPS[Math.min(index + 1, ANNAHME_STEPS.length - 1)] ?? step;
}

export function previousAnnahmeStep(step: AnnahmeStep): AnnahmeStep {
  const index = annahmeStepIndex(step);

  return ANNAHME_STEPS[Math.max(index - 1, 0)] ?? step;
}
