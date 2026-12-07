import { notFound } from "next/navigation";
import { SentryDiagnosticControl } from "@/lib/observability/sentry-diagnostic-control";
import { isSentryDiagnosticEnabled } from "@/lib/observability/sentry-options";

export default async function SentryDiagnosticPage({
  searchParams,
}: {
  searchParams: Promise<{ throw?: string }>;
}) {
  if (!isSentryDiagnosticEnabled()) {
    notFound();
  }

  const params = await searchParams;
  if (params.throw === "1") {
    throw new Error("Sentry frontend diagnostic probe — intentional");
  }

  return <SentryDiagnosticControl />;
}
