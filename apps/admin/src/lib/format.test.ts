import { describe, expect, it } from "vitest";
import { formatBytes, formatCents, formatDate, formatDateTime, formatNumber } from "./format";

const nbsp = (value: string) => value.replace(/ /g, " ");

describe("de-DE formatting", () => {
  it("formats numbers and euro amounts from cents", () => {
    expect(formatNumber(1234567)).toBe("1.234.567");
    expect(nbsp(formatCents(1999))).toBe("19,99 €");
    expect(nbsp(formatCents(123456789, { compact: true }))).toBe("1.234.568 €");
    expect(formatCents(null)).toBe("–");
  });

  it("formats dates in Europe/Berlin", () => {
    expect(formatDate("2026-12-07T23:30:00Z")).toBe("08.12.2026");
    expect(formatDateTime("2026-06-01T08:05:00Z")).toBe("01.06.2026, 10:05");
    expect(formatDate(null)).toBe("–");
    expect(formatDate("not a date")).toBe("–");
  });

  it("formats byte sizes", () => {
    expect(formatBytes(512)).toBe("512 B");
    expect(nbsp(formatBytes(1536))).toBe("1,5 KB");
    expect(nbsp(formatBytes(5 * 1024 ** 3))).toBe("5 GB");
  });
});
