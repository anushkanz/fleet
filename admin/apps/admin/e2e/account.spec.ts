import { expect, test } from '@playwright/test';
import { revealStaffNav, signOut } from './nav';

test('a clerk can open account settings, change language and sign out', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();

  await expect((await revealStaffNav(page)).getByText('Daily work')).toBeVisible();
  if (await page.getByRole('button', { name: 'Close', exact: true }).isVisible()) {
    await page.getByRole('button', { name: 'Close', exact: true }).click();
  }
  await page.getByRole('button', { name: 'Account menu' }).click();
  await page.getByRole('menuitem', { name: 'Account settings' }).click();
  await expect(page.getByRole('heading', { name: 'Account' })).toBeVisible();
  await expect(page.getByText('clerk@example.test')).toBeVisible();
  await page.locator('#language').selectOption('en');

  await signOut(page);
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();
});
