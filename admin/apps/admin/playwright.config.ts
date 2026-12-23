import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  use: {
    baseURL: 'http://127.0.0.1:3010',
    trace: 'off',
  },
  webServer: [
    {
      command: 'node e2e/mock-api.mjs',
      url: 'http://127.0.0.1:8010/api/v1/health',
      reuseExistingServer: false,
    },
    {
      command:
        'node ./scripts/copy-help.mjs && pnpm exec next dev --hostname 127.0.0.1 --port 3010',
      url: 'http://127.0.0.1:3010/sign-in',
      reuseExistingServer: false,
      env: { API_BASE_URL: 'http://127.0.0.1:8010' },
    },
  ],
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    { name: 'phone', use: { ...devices['Pixel 7'] } },
  ],
});
