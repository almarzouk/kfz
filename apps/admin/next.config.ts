import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "standalone",
  transpilePackages: ["@werkstattos/ui", "@werkstattos/api-client"],
};

export default nextConfig;
