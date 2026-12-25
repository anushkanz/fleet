import { defineConfig, devices } from '@playwright/test';

const appPort = process.env.E2E_STAFF_PORT ?? '3110';
const mockPort = process.env.E2E_MOCK_PORT ?? '8110';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  use: {
    baseURL: `http://127.0.0.1:${appPort}`,
    trace: 'off',
  },
  webServer: [
    {
      command: 'node e2e/mock-api.mjs',
      url: `http://127.0.0.1:${mockPort}/api/v1/health`,
      reuseExistingServer: false,
      env: { MOCK_API_PORT: mockPort },
    },
    {
      command: `node ./scripts/copy-help.mjs && pnpm exec next dev --hostname 127.0.0.1 --port ${appPort}`,
      url: `http://127.0.0.1:${appPort}/sign-in`,
      reuseExistingServer: false,
      env: { API_BASE_URL: `http://127.0.0.1:${mockPort}` },
    },
  ],
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    { name: 'phone', use: { ...devices['Pixel 7'] } },
  ],
});
