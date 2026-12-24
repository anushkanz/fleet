import path from 'node:path';
import type { NextConfig } from 'next';
import { privateHeaders } from './lib/headers';

const config: NextConfig = {
  // One folder with everything needed to run, for the server.
  output: 'standalone',
  outputFileTracingRoot: path.join(import.meta.dirname, '../..'),
  transpilePackages: ['@fleet/ui', '@fleet/api-client'],
  poweredByHeader: false,
  headers: async () => [{ source: '/:path*', headers: privateHeaders }],
};

export default config;
