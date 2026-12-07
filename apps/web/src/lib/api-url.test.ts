import { describe, expect, it } from "vitest";

import { getApiBaseUrl, joinApiUrl } from "./api";

describe("joinApiUrl", () => {
  it("returns the base without a trailing slash for an empty path", () => {
    expect(joinApiUrl("/api/v1", "")).toBe("/api/v1");
    expect(joinApiUrl("/api/v1/", "")).toBe("/api/v1");
    expect(joinApiUrl("https://api.example.test/api/v1/", "")).toBe("https://api.example.test/api/v1");
  });

  it("joins with exactly one slash", () => {
    expect(joinApiUrl("/api/v1", "/customers")).toBe("/api/v1/customers");
    expect(joinApiUrl("/api/v1/", "/customers")).toBe("/api/v1/customers");
    expect(joinApiUrl("/api/v1//", "//customers?page=2")).toBe("/api/v1/customers?page=2");
    expect(joinApiUrl("/api/v1", "customers/1")).toBe("/api/v1/customers/1");
  });

  it("keeps the protocol slashes of an absolute base", () => {
    expect(joinApiUrl("https://api.example.test/api/v1", "/vehicles")).toBe(
      "https://api.example.test/api/v1/vehicles",
    );
  });
});

describe("getApiBaseUrl", () => {
  it("has no trailing slash, so `${base}/resource` never contains //", () => {
    const base = getApiBaseUrl();

    expect(base.endsWith("/")).toBe(false);
    expect(`${base}/customers`).not.toMatch(/[^:]\/\//);
  });
});
