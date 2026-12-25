import { expect, test } from '@playwright/test';
import { revealStaffNav } from './nav';

const accounts = [
  { email: 'manager@example.test', twoStep: false },
  { email: 'clerk@example.test', twoStep: false },
  { email: 'admin@example.test', twoStep: true },
  { email: 'senior@example.test', twoStep: true },
] as const;

for (const account of accounts) {
  test(`${account.email} cannot open a drivers screen`, async ({ page }) => {
    await page.goto('/sign-in');
    await page.getByLabel('Email').fill(account.email);
    await page.getByLabel('Password').fill('password');
    await page.getByRole('button', { name: 'Sign in' }).click();
    if (account.twoStep) {
      await page.getByLabel('Two-step code').fill('123456');
      await page.getByRole('button', { name: 'Continue' }).click();
    }
    await expect(
      page.getByRole('heading', {
        name: account.email === 'senior@example.test' ? 'Reports' : 'Home',
      }),
    ).toBeVisible();
    await expect((await revealStaffNav(page)).getByRole('link', { name: 'Drivers' })).toHaveCount(
      0,
    );
    await page.goto('/drivers');
    await expect(page.getByRole('heading', { name: 'Drivers' })).toHaveCount(0);
  });
}
