export type SentryClientOptions = {
  dsn: string;
  release?: string;
  environment?: string;
  sendDefaultPii: false;
};

export function createSentryOptions(env: {
  dsn?: string;
  release?: string;
  environment?: string;
} = {}): SentryClientOptions | null {
  const dsn = env.dsn ?? process.env.NEXT_PUBLIC_SENTRY_DSN;
  if (!dsn) {
    return null;
  }

  return {
    dsn,
    release: env.release ?? process.env.NEXT_PUBLIC_SENTRY_RELEASE,
    environment:
      env.environment ??
      process.env.NEXT_PUBLIC_SENTRY_ENVIRONMENT ??
      process.env.NODE_ENV,
    sendDefaultPii: false,
  };
}

export function isSentryDiagnosticEnabled(env: {
  nodeEnv?: string;
  appEnv?: string;
} = {}): boolean {
  const nodeEnv = env.nodeEnv ?? process.env.NODE_ENV;
  const appEnv =
    env.appEnv ?? process.env.NEXT_PUBLIC_SENTRY_ENVIRONMENT;

  if (appEnv === "production") {
    return false;
  }

  if (nodeEnv === "production" && (appEnv === undefined || appEnv === "")) {
    return false;
  }

  return (
    appEnv === "local" ||
    appEnv === "development" ||
    appEnv === "testing" ||
    appEnv === "test" ||
    appEnv === "staging" ||
    nodeEnv === "development" ||
    nodeEnv === "test"
  );
}
