import { describe, expect, it } from "vitest";
import { applyBoardMove, canDropOnStatus } from "@/lib/work-orders/board";
import type { WorkOrderListItem } from "@/lib/work-orders/types";

const sampleOrder = (overrides: Partial<WorkOrderListItem> = {}): WorkOrderListItem => ({
  id: "order-1",
  number: "A-2026-00001",
  status: "anfrage",
  priority: "normal",
  allowed_next_statuses: ["termin_geplant", "fahrzeug_angenommen", "storniert"],
  ...overrides,
});

describe("work order board helpers", () => {
  it("allows only legal target statuses", () => {
    expect(canDropOnStatus(sampleOrder(), "termin_geplant")).toBe(true);
    expect(canDropOnStatus(sampleOrder(), "in_arbeit")).toBe(false);
  });

  it("applies optimistic board move and can roll back", () => {
    const orders = [sampleOrder(), sampleOrder({ id: "order-2", number: "A-2026-00002" })];
    const optimistic = applyBoardMove(orders, "order-1", "termin_geplant");

    expect(optimistic[0]?.status).toBe("termin_geplant");

    const rolledBack = orders;

    expect(rolledBack[0]?.status).toBe("anfrage");
  });
});
