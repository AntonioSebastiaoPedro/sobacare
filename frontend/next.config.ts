import type { NextConfig } from "next";

// A API Laravel (nginx) recebe /api, /sanctum e /broadcasting na mesma origem que a interface:
// a sessão Sanctum vive num cookie HttpOnly e não há CORS. Em produção o nginx encaminha estes
// caminhos antes de chegarem ao Next; em desenvolvimento são estes rewrites que o fazem.
const api = process.env.API_PROXY ?? "http://localhost:31680";

const nextConfig: NextConfig = {
  output: "standalone",
  poweredByHeader: false,
  cacheComponents: true,
  partialPrefetching: true,
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
  async rewrites() {
    return [
      { source: "/api/:path*", destination: `${api}/api/:path*` },
      { source: "/sanctum/:path*", destination: `${api}/sanctum/:path*` },
      { source: "/broadcasting/:path*", destination: `${api}/broadcasting/:path*` },
    ];
  },
};

export default nextConfig;
