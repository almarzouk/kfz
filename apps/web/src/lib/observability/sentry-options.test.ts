import { describe, expect, it } from "vitest";
import {
  createSentryOptions,
  isSentryDiagnosticEnabled,
} from "./sentry-options";

describe("createSentryOptions", () => {
  it("does not initialise when a DSN is absent", () => {
    expect(createSentryOptions({ dsn: "" })).toBeNull();
    expect(createSentryOptions({ dsn: undefined })).toBeNull();
  });

  it("initialises with sendDefaultPii disabled when a DSN is present", () => {
    expect(
      createSentryOptions({
        dsn: "https://public@o0.ingest.de.sentry.io/1",
        release: "sha-abc",
        environment: "staging",
      }),
    ).toEqual({
      dsn: "https://public@o0.ingest.de.sentry.io/1",
      release: "sha-abc",
      environment: "staging",
      sendDefaultPii: false,
    });
  });
});

describe("isSentryDiagnosticEnabled", () => {
  it("is not reachable in a production build", () => {
    expect(
      isSentryDiagnosticEnabled({
        nodeEnv: "production",
        appEnv: "production",
      }),
    ).toBe(false);
    expect(
      isSentryDiagnosticEnabled({ nodeEnv: "production", appEnv: undefined }),
    ).toBe(false);
  });

  it("is available in local, testing and staging", () => {
    expect(
      isSentryDiagnosticEnabled({ nodeEnv: "development", appEnv: "local" }),
    ).toBe(true);
    expect(
      isSentryDiagnosticEnabled({ nodeEnv: "test", appEnv: "testing" }),
    ).toBe(true);
    expect(
      isSentryDiagnosticEnabled({ nodeEnv: "production", appEnv: "staging" }),
    ).toBe(true);
  });
});
