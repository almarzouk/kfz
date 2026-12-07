import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { submitDemoCheckout } from "./api";
import {
  formatCardNumber,
  formatExpiry,
  isExpiryInFuture,
  isLuhnValid,
  validateDemoCard,
  type DemoCardInput,
} from "./card-validation";

const NOW = new Date(2026, 11, 7); // 7 Dec 2026

const VALID_CARD: DemoCardInput = {
  holder: "Erika Musterfrau",
  number: "4242 4242 4242 4242",
  expiry: "12/30",
  cvc: "123",
};

describe("demo card validation", () => {
  it("accepts the 4242 test card and checks the Luhn digit", () => {
    expect(isLuhnValid("4242 4242 4242 4242")).toBe(true);
    expect(isLuhnValid("4242424242424241")).toBe(false);
    expect(isLuhnValid("5555555555554444")).toBe(true);
    expect(isLuhnValid("1234")).toBe(false);
    expect(validateDemoCard(VALID_CARD, NOW)).toEqual({});
  });

  it("rejects a bad checksum or format", () => {
    expect(validateDemoCard({ ...VALID_CARD, number: "4242 4242 4242 4241" }, NOW).number).toMatch(/Prüfziffer/);
    expect(validateDemoCard({ ...VALID_CARD, number: "4242-abcd" }, NOW).number).toBeDefined();
    expect(validateDemoCard({ ...VALID_CARD, number: "" }, NOW).number).toBeDefined();
  });

  it("requires an expiry date in the future", () => {
    expect(isExpiryInFuture("12/26", NOW)).toBe(true); // valid through Dec 2026
    expect(isExpiryInFuture("11/26", NOW)).toBe(false);
    expect(isExpiryInFuture("13/30", NOW)).toBe(false);
    expect(isExpiryInFuture("00/30", NOW)).toBe(false);
    expect(validateDemoCard({ ...VALID_CARD, expiry: "01/20" }, NOW).expiry).toMatch(/abgelaufen/);
    expect(validateDemoCard({ ...VALID_CARD, expiry: "1230" }, NOW).expiry).toMatch(/MM\/JJ/);
  });

  it("requires a 3–4 digit CVC and a holder", () => {
    expect(validateDemoCard({ ...VALID_CARD, cvc: "12" }, NOW).cvc).toBeDefined();
    expect(validateDemoCard({ ...VALID_CARD, cvc: "1234" }, NOW).cvc).toBeUndefined();
    expect(validateDemoCard({ ...VALID_CARD, cvc: "12a" }, NOW).cvc).toBeDefined();
    expect(validateDemoCard({ ...VALID_CARD, holder: " " }, NOW).holder).toBeDefined();
  });

  it("formats number and expiry while typing", () => {
    expect(formatCardNumber("4242424242424242")).toBe("4242 4242 4242 4242");
    expect(formatExpiry("1230")).toBe("12/30");
    expect(formatExpiry("1")).toBe("1");
  });
});

describe("demo checkout submit", () => {
  const fetchMock = vi.fn();

  beforeEach(() => {
    fetchMock.mockReset();
    fetchMock.mockImplementation(async (url: string) => {
      if (String(url).includes("csrf-cookie")) {
        return new Response(null, { status: 204 });
      }

      return new Response(
        JSON.stringify({
          data: {
            demo: true,
            message: "Tarif Pro – Demo aktiviert",
            cycle: "monthly",
            plan: { key: "pro", name: "Pro", price_monthly_cents: 9900, price_yearly_cents: 99000, limits: {}, features: [] },
          },
        }),
        { status: 200, headers: { "Content-Type": "application/json" } },
      );
    });
    vi.stubGlobal("fetch", fetchMock);
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it("sends only the plan key — never the card fields", async () => {
    const result = await submitDemoCheckout("pro", VALID_CARD, NOW);

    expect(result.ok).toBe(true);

    const checkoutCalls = fetchMock.mock.calls.filter(([url]) => String(url).includes("/demo/checkout"));
    expect(checkoutCalls).toHaveLength(1);

    const [url, init] = checkoutCalls[0] as [string, RequestInit];
    expect(url).toMatch(/\/demo\/checkout$/);
    expect(init.method).toBe("POST");
    expect(JSON.parse(String(init.body))).toEqual({ plan: "pro" });

    // Nothing card-like anywhere in any request.
    const everything = JSON.stringify(fetchMock.mock.calls);
    expect(everything).not.toContain("4242");
    expect(everything).not.toContain("Erika");
    expect(everything).not.toContain("12/30");
  });

  it("does not call the API when the card is invalid", async () => {
    const result = await submitDemoCheckout("pro", { ...VALID_CARD, number: "4242 4242 4242 4241" }, NOW);

    expect(result).toEqual({ ok: false, errors: { number: expect.any(String) } });
    expect(fetchMock).not.toHaveBeenCalled();
  });
});
