import type { NextConfig } from "next";
import createNextIntlPlugin from 'next-intl/plugin';

const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8010').replace(/\/+$/, '');

// Security headers for every response. frame-ancestors / X-Frame-Options stop
// the storefront being embedded in another site (clickjacking); HSTS forces
// HTTPS; the rest limit sniffing, referrer leakage and browser features.
const securityHeaders = [
  { key: 'Strict-Transport-Security', value: 'max-age=31536000; includeSubDomains' },
  { key: 'X-Frame-Options', value: 'DENY' },
  { key: 'Content-Security-Policy', value: "frame-ancestors 'none'" },
  { key: 'X-Content-Type-Options', value: 'nosniff' },
  { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
  { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=(), payment=()' },
];

const nextConfig: NextConfig = {
  // NEXT_DIST_DIR lets a production build go to a separate folder while the live
  // server keeps serving .next; the folders are swapped once the build succeeds.
  distDir: process.env.NEXT_DIST_DIR || '.next',
  cacheComponents: true,
  // Do not advertise the framework/version in a response header.
  poweredByHeader: false,
  // LOW_MEMORY_BUILD=1 (the production box): one static-generation worker
  // with few pages in flight. Several workers ran this machine out of memory
  // mid-build. Normal builds keep the defaults.
  ...(process.env.LOW_MEMORY_BUILD === '1'
    ? {
        experimental: {
          cpus: 1,
          staticGenerationMaxConcurrency: 2,
          staticGenerationMinPagesPerWorker: 1000,
          staticGenerationRetryCount: 2,
        },
      }
    : {}),
  typescript: {
    // The production box is low on RAM and the separate type-check phase can
    // run it out of memory. Types are still checked in development and in a
    // normal `next build`; set SKIP_TYPECHECK=1 to skip only that phase here.
    ignoreBuildErrors: process.env.SKIP_TYPECHECK === '1',
  },
  async headers() {
    return [{ source: '/:path*', headers: securityHeaders }];
  },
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
