import type { NextConfig } from "next";
import createNextIntlPlugin from 'next-intl/plugin';

const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8010').replace(/\/+$/, '');

const nextConfig: NextConfig = {
  // NEXT_DIST_DIR lets a production build go to a separate folder while the live
  // server keeps serving .next; the folders are swapped once the build succeeds.
  distDir: process.env.NEXT_DIST_DIR || '.next',
  cacheComponents: true,
  // Admin-uploaded font files, served same-origin so browsers load them without CORS.
  async rewrites() {
    return [{ source: '/brand-files/:path*', destination: `${API_URL}/storage/:path*` }];
  },
  partialPrefetching: true,
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

const withNextIntl = createNextIntlPlugin('./src/i18n/request.ts');

export default withNextIntl(nextConfig);
