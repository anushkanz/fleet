import { expect, test } from '@playwright/test';

async function signInAdmin(page: import('@playwright/test').Page) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('admin@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.getByLabel('Two-step code').fill('123456');
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
}

test('an administrator can edit lists and settings', async ({ page }, testInfo) => {
  const name = `Van ${testInfo.project.name}`;
  await signInAdmin(page);
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Lists' })
    .click();
  await expect(page.getByRole('heading', { name: 'Lists' })).toBeVisible();
  await page.getByRole('textbox', { name: 'Name' }).first().fill(name);
  await page.getByRole('button', { name: 'Add' }).click();
  const row = page.getByRole('listitem').filter({ has: page.locator(`input[value="${name}"]`) });
  await expect(row.getByRole('textbox', { name: 'Name' })).toHaveValue(name);
  await row.getByRole('button', { name: 'Switch off' }).click();
  await expect(row.getByText('Off')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Settings' })
    .click();
  await expect(page.getByRole('heading', { name: 'Settings' })).toBeVisible();
  await page.getByLabel('Reminder days').fill('30, 14, 7');
  await page.getByLabel('Daily email time').fill('07:30');
  await page.getByLabel('Second review step').check();
  await page.getByRole('button', { name: 'Save settings' }).click();
  await expect(page.getByText('Settings saved.')).toBeVisible();
});

test('a clerk cannot open lists or settings', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await page.goto('/lists');
  await expect(page.getByRole('heading', { name: 'Lists' })).toHaveCount(0);
  await page.goto('/settings');
  await expect(page.getByRole('heading', { name: 'Settings' })).toHaveCount(0);
});
