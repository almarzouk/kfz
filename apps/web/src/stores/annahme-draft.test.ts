import { beforeEach, describe, expect, it } from "vitest";
import {
  nextAnnahmeStep,
  previousAnnahmeStep,
  useAnnahmeDraftStore,
} from "./annahme-draft";

describe("annahme draft store", () => {
  beforeEach(() => {
    useAnnahmeDraftStore.getState().reset();
  });

  it("advances and retreats through wizard steps", () => {
    expect(nextAnnahmeStep("identify")).toBe("contact");
    expect(nextAnnahmeStep("signature")).toBe("done");
    expect(previousAnnahmeStep("contact")).toBe("identify");
    expect(previousAnnahmeStep("identify")).toBe("identify");
  });

  it("stores identity, mileage, and checklist fields", () => {
    const store = useAnnahmeDraftStore.getState();

    store.setIdentity({
      customerId: "cust-1",
      vehicleId: "veh-1",
      vehiclePlate: "EM-A 1234",
      customerName: "Max Mustermann",
      entrySource: "vehicle",
    });
    store.setStep("checklist");
    store.setMileageKm("12345");
    store.setChecklistField("spare_wheel", "yes");

    const state = useAnnahmeDraftStore.getState();

    expect(state.vehiclePlate).toBe("EM-A 1234");
    expect(state.step).toBe("checklist");
    expect(state.mileageKm).toBe("12345");
    expect(state.checklist.spare_wheel).toBe("yes");
    expect(state.entrySource).toBe("vehicle");
  });

  it("reset clears a completed draft", () => {
    useAnnahmeDraftStore.getState().setIdentity({
      customerId: "cust-1",
      vehicleId: "veh-1",
      vehiclePlate: "EM-A 1234",
      customerName: "Max Mustermann",
    });
    useAnnahmeDraftStore.getState().setReportId("report-1");
    useAnnahmeDraftStore.getState().setStep("done");
    useAnnahmeDraftStore.getState().reset();

    const state = useAnnahmeDraftStore.getState();

    expect(state.step).toBe("identify");
    expect(state.reportId).toBeNull();
    expect(state.vehiclePlate).toBe("");
  });

  it("restores persisted draft fields after a simulated reload", () => {
    useAnnahmeDraftStore.getState().setIdentity({
      customerId: "cust-1",
      vehicleId: "veh-1",
      vehiclePlate: "EM-A 1234",
      customerName: "Max Mustermann",
    });
    useAnnahmeDraftStore.getState().setStep("damage");
    useAnnahmeDraftStore.getState().setMileageKm("54321");

    const snapshot = useAnnahmeDraftStore.getState();

    useAnnahmeDraftStore.getState().reset();
    useAnnahmeDraftStore.setState({
      customerId: snapshot.customerId,
      vehicleId: snapshot.vehicleId,
      vehiclePlate: snapshot.vehiclePlate,
      customerName: snapshot.customerName,
      step: snapshot.step,
      mileageKm: snapshot.mileageKm,
    });

    const restored = useAnnahmeDraftStore.getState();

    expect(restored.step).toBe("damage");
    expect(restored.mileageKm).toBe("54321");
    expect(restored.vehiclePlate).toBe("EM-A 1234");
  });
});
