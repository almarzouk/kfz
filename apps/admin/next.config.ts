import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "standalone",
  transpilePackages: ["@werkstattos/ui", "@werkstattos/api-client"],
  // In production Caddy proxies /api/*, /sanctum/* and /up on the admin host
  // straight to the API, so these rewrites only matter for local development
  // (same-origin session cookies without CORS).
  async rewrites() {
    const apiOrigin = process.env.API_PROXY_TARGET ?? "http://127.0.0.1:8000";

    return [
      { source: "/api/:path*", destination: `${apiOrigin}/api/:path*` },
      { source: "/sanctum/:path*", destination: `${apiOrigin}/sanctum/:path*` },
    ];
  },
};

export default nextConfig;
