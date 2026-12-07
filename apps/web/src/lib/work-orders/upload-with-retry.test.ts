import { describe, expect, it, vi } from "vitest";
import { uploadWithRetry } from "@/lib/work-orders/upload-with-retry";

describe("uploadWithRetry", () => {
  it("retries failed uploads before succeeding", async () => {
    const operation = vi
      .fn()
      .mockRejectedValueOnce(new Error("network"))
      .mockRejectedValueOnce(new Error("network"))
      .mockResolvedValue("ok");

    const result = await uploadWithRetry(operation, 3, 1);

    expect(result).toBe("ok");
    expect(operation).toHaveBeenCalledTimes(3);
  });

  it("throws after exhausting attempts", async () => {
    const operation = vi.fn().mockRejectedValue(new Error("network"));

    await expect(uploadWithRetry(operation, 2, 1)).rejects.toThrow("network");
    expect(operation).toHaveBeenCalledTimes(2);
  });
});
