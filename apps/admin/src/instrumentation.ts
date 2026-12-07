import { createSentryOptions } from "@/lib/observability/sentry-options";

export async function register(): Promise<void> {
  const options = createSentryOptions();
  if (!options) {
    return;
  }

  const Sentry = await import("@sentry/nextjs");
  Sentry.init(options);
}

export const onRequestError = async (
  ...args: Parameters<typeof import("@sentry/nextjs").captureRequestError>
): Promise<void> => {
  if (!createSentryOptions()) {
    return;
  }

  const Sentry = await import("@sentry/nextjs");
  Sentry.captureRequestError(...args);
};
