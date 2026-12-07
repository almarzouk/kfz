import * as Sentry from "@sentry/nextjs";
import { createSentryOptions } from "@/lib/observability/sentry-options";

const options = createSentryOptions();
if (options) {
  Sentry.init(options);
}
