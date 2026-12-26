import type { NextConfig } from "next";
import createNextIntlPlugin from "next-intl/plugin";

const withNextIntl = createNextIntlPlugin("./src/i18n/request.ts");

const nextConfig: NextConfig = {
  output: "standalone",
  // Next 16 blocks its dev resources for every host but localhost; without them the
  // page never becomes interactive under 127.0.0.1, which is what the E2E run uses.
  allowedDevOrigins: ["127.0.0.1"],
  transpilePackages: ["@werkstattos/ui", "@werkstattos/api-client"],
  async rewrites() {
    const apiOrigin = process.env.API_PROXY_TARGET ?? "http://127.0.0.1:8000";

    return [
      {
        source: "/api/:path*",
        destination: `${apiOrigin}/api/:path*`,
      },
      {
        source: "/sanctum/:path*",
        destination: `${apiOrigin}/sanctum/:path*`,
      },
    ];
  },
};

export default withNextIntl(nextConfig);
