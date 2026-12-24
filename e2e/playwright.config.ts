import { defineConfig, devices } from '@playwright/test';

const appPort = process.env.E2E_APP_PORT ?? '3020';

export default defineConfig({
  testDir: '.',
  testMatch: '*.spec.ts',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 90_000,
  expect: { timeout: 15_000 },
  use: {
    baseURL: `http://127.0.0.1:${appPort}`,
    trace: 'off',
  },
  webServer: {
    command: 'bash ../scripts/e2e-setup.sh',
    url: `http://127.0.0.1:${appPort}/sign-in`,
    reuseExistingServer: false,
    timeout: 180_000,
  },
  globalTeardown: './teardown.ts',
  projects: [{ name: 'desktop', use: { ...devices['Desktop Chrome'] } }],
});
