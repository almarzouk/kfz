import { describe, expect, it, vi } from "vitest";
import {
  DEMO_MODE_MESSAGE,
  isDemoModeBody,
  notifyDemoModeBlocked,
  subscribeDemoModeBlocked,
} from "./demo-mode";

describe("demo mode helpers", () => {
  it("recognises the API demo-mode body", () => {
    expect(isDemoModeBody({ message: DEMO_MODE_MESSAGE, demo_mode: true })).toBe(true);
    expect(isDemoModeBody({ message: "Forbidden" })).toBe(false);
    expect(isDemoModeBody(null)).toBe(false);
  });

  it("notifies subscribers until they unsubscribe", () => {
    const listener = vi.fn();
    const unsubscribe = subscribeDemoModeBlocked(listener);

    notifyDemoModeBlocked();
    unsubscribe();
    notifyDemoModeBlocked();

    expect(listener).toHaveBeenCalledTimes(1);
    expect(listener).toHaveBeenCalledWith(DEMO_MODE_MESSAGE);
  });
});
