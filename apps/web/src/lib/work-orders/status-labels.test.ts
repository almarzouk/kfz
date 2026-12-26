import { describe, expect, it } from "vitest";
import {
  getWorkOrderStatusLabel,
  readableSummary,
  sortAllowedStatuses,
} from "@/lib/work-orders/status-labels";

describe("work order status labels", () => {
  it("returns German labels for statuses", () => {
    expect(getWorkOrderStatusLabel("in_arbeit")).toBe("In Arbeit");
    expect(getWorkOrderStatusLabel("storniert")).toBe("Storniert");
  });

  it("reads the raw status in a history entry as a label", () => {
    expect(readableSummary("Status: in_arbeit")).toBe("Status: In Arbeit");
    expect(readableSummary("50.000 km")).toBe("50.000 km");
  });

  it("sorts allowed statuses with happy path first", () => {
    expect(
      sortAllowedStatuses([
        "storniert",
        "qualitaetskontrolle",
        "in_arbeit",
      ]),
    ).toEqual(["in_arbeit", "qualitaetskontrolle", "storniert"]);
  });
});
