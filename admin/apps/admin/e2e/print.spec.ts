import { expect, test } from '@playwright/test';

async function signIn(
  page: import('@playwright/test').Page,
  email: 'manager@example.test' | 'clerk@example.test' | 'admin@example.test',
) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  if (email === 'admin@example.test') {
    await page.getByLabel('Two-step code').fill('123456');
    await page.getByRole('button', { name: 'Continue' }).click();
  }
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
}

test('a clerk can print a paper book PDF', async ({ page }, testInfo) => {
  const registration = `WP PRINT ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Vehicles' })
    .click();
  await page.getByRole('link', { name: 'Create vehicle' }).click();
  await page.getByLabel('Registration number').fill(registration);
  await page.getByLabel('Type', { exact: true }).selectOption({ label: 'Van' });
  await page.getByLabel('Group').selectOption({ label: 'Colombo' });
  await page.getByLabel('Fuel type').selectOption({ label: 'Diesel' });
  await page.getByLabel('Ownership').fill('Organisation');
  await page.getByLabel('Tank size').fill('70');
  await page.getByLabel('Current mileage').fill('12000');
  await page.getByRole('button', { name: 'Create vehicle' }).click();
  await expect(page.getByText('Vehicle created.')).toBeVisible();

  await page.getByRole('button', { name: 'Sign out' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();
  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Trips' })
    .click();
  await expect(page.getByRole('heading', { name: 'Print paper book' })).toBeVisible();
  await page.getByLabel('Print vehicle').selectOption({ label: registration });
  const download = page.waitForEvent('download');
  await page.getByRole('button', { name: 'Print PDF' }).click();
  const file = await download;
  expect(file.suggestedFilename()).toBe('paper-book.pdf');
});

test('an administrator cannot open the trips print route', async ({ page }) => {
  await signIn(page, 'admin@example.test');
  const response = await page.request.get(
    '/trips/print?vehicle=missing&from=2026-12-24&to=2026-12-24',
  );
  expect(response.status()).toBe(404);
});
