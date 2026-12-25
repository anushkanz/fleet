import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { expect, test } from '@playwright/test';
import { totp } from './totp';

const root = path.resolve(import.meta.dirname, '..');
const apiDir = path.join(root, 'api');
const logPath = path.join(apiDir, 'storage/logs/laravel.log');
const appUrl = process.env.E2E_APP_URL ?? 'http://127.0.0.1:3120';
const apiUrl = process.env.E2E_API_URL ?? 'http://127.0.0.1:8120';

function artisanEnv(): NodeJS.ProcessEnv {
  const appKey = readFileSync(path.join(root, 'e2e/.run/app_key'), 'utf8')
    .replace(/\u001b\[[0-9;]*m/g, '')
    .trim();

  return {
    ...process.env,
    APP_ENV: 'local',
    APP_KEY: appKey,
    APP_URL: process.env.E2E_API_URL ?? 'http://127.0.0.1:8120',
    STAFF_APP_URL: appUrl,
    DB_CONNECTION: 'pgsql',
    DB_HOST: '127.0.0.1',
    DB_PORT: '5432',
    DB_DATABASE: process.env.E2E_DB ?? 'fleet_e2e',
    DB_USERNAME: process.env.DB_USERNAME ?? 'fleet',
    DB_PASSWORD: process.env.DB_PASSWORD ?? 'fleet',
    CACHE_STORE: 'redis',
    REDIS_CLIENT: 'phpredis',
    REDIS_HOST: '127.0.0.1',
    REDIS_PORT: '6379',
    REDIS_DB: '7',
    REDIS_CACHE_DB: '8',
    REDIS_PREFIX: 'fleet_e2e_',
    MAIL_MAILER: 'log',
  };
}

function createSuperAdmin(email: string): string {
  const output = execFileSync(
    'php',
    ['artisan', '--no-ansi', 'fleet:create-super-admin', email, '--name=E2E Super Admin', '--generate'],
    { cwd: apiDir, env: artisanEnv(), encoding: 'utf8' },
  );
  const plain = output.replace(/\u001b\[[0-9;]*m/g, '');
  const match = plain.match(/Password \(shown once, store it in your password manager\): (\S+)/);
  if (!match) {
    throw new Error(`The super admin password was not printed.\n${plain}`);
  }
  return match[1]!;
}

function invitationUrl(email: string): string {
  const log = readFileSync(logPath, 'utf8').replaceAll('&amp;', '&');
  const encoded = encodeURIComponent(email);
  const matches = [
    ...log.matchAll(new RegExp(`${appUrl.replaceAll('.', '\\.')}/set-password\\?[^\\s"'<>]+`, 'g')),
  ];
  const found = matches
    .map((match) => match[0]!)
    .reverse()
    .find((url) => url.includes(email) || url.includes(encoded));
  if (!found) {
    throw new Error(`No set-password link for ${email} was written to the mail log.`);
  }
  return found;
}

async function finishTwoStep(page: import('@playwright/test').Page) {
  const secretLine = page.getByText(/^Secret:/);
  await expect(secretLine).toBeVisible();
  const secret = (await secretLine.innerText()).replace(/^Secret:\s*/, '').trim();
  await page.getByLabel('Two-step code').fill(totp(secret));
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
}

test('a super admin creates a clerk who sets a password and signs in', async ({ page }) => {
  const stamp = Date.now();
  const superEmail = `super.${stamp}@example.test`;
  const clerkEmail = `clerk.${stamp}@example.test`;
  const clerkPassword = 'clerk-password-e2e';
  const superPassword = createSuperAdmin(superEmail);

  const apiSignIn = await fetch(`${apiUrl}/api/v1/sign-in`, {
    method: 'POST',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify({ email: superEmail, password: superPassword }),
  });
  const apiBody = await apiSignIn.text();
  expect(apiSignIn.status, apiBody).toBe(200);
  expect(apiBody).toContain('two_factor_setup_required');

  await page.goto('/sign-in');
  await page.getByLabel('Email').fill(superEmail);
  await page.getByLabel('Password').fill(superPassword);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Two-step login' })).toBeVisible();
  await finishTwoStep(page);
  await expect(page.getByText('Signed in as E2E Super Admin, Super admin.')).toBeVisible();

  await page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Users' }).click();
  await page.getByRole('link', { name: 'Create user' }).click();
  await page.getByLabel('Name').fill('E2E Clerk');
  await page.getByLabel('Email').fill(clerkEmail);
  await page.getByLabel('Role').selectOption('clerk');
  await page.getByRole('button', { name: 'Create user' }).click();
  await expect(page.getByText('User created. A set-password link was emailed.')).toBeVisible();
  await expect(page.getByText('E2E Clerk')).toBeVisible();

  await page.getByRole('button', { name: 'Account menu' }).click();
  await page.getByRole('menuitem', { name: 'Sign out' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();

  await expect
    .poll(() => {
      try {
        return invitationUrl(clerkEmail);
      } catch {
        return '';
      }
    })
    .not.toBe('');

  await page.goto(invitationUrl(clerkEmail));
  await page.getByLabel('New password').fill(clerkPassword);
  await page.getByLabel('Repeat password').fill(clerkPassword);
  await page.getByRole('button', { name: 'Set password' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();

  await page.getByLabel('Email').fill(clerkEmail);
  await page.getByLabel('Password').fill(clerkPassword);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await expect(page.getByText('Signed in as E2E Clerk, Clerk.')).toBeVisible();
  await expect(
    page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Users' }),
  ).toHaveCount(0);
});
