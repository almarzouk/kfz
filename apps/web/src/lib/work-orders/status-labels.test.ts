import { describe, expect, it } from "vitest";
import {
  getWorkOrderStatusLabel,
  sortAllowedStatuses,
} from "@/lib/work-orders/status-labels";

describe("work order status labels", () => {
  it("returns German labels for statuses", () => {
    expect(getWorkOrderStatusLabel("in_arbeit")).toBe("In Arbeit");
    expect(getWorkOrderStatusLabel("storniert")).toBe("Storniert");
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
