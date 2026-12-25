import { expect, test } from '@playwright/test';

async function signIn(page: import('@playwright/test').Page, email: string, twoStep: boolean) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  if (twoStep) {
    await page.getByLabel('Two-step code').fill('123456');
    await page.getByRole('button', { name: 'Continue' }).click();
  }
  await expect(
    page.getByRole('heading', { name: email === 'senior@example.test' ? 'Reports' : 'Home' }),
  ).toBeVisible();
}

test('a transport manager can preview, import and undo a vehicle spreadsheet', async ({
  page,
}, testInfo) => {
  const registration = `WP IMP ${testInfo.project.name}`;
  await signIn(page, 'manager@example.test', false);
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Import' })
    .click();
  await expect(page.getByRole('heading', { name: 'Import', exact: true })).toBeVisible();
  await expect(page.getByRole('link', { name: 'CSV' }).first()).toBeVisible();

  const csv = `registration_number,vehicle_type,vehicle_group,fuel_type,ownership,status,tank_size,current_mileage\n${registration},Van,Colombo,Diesel,Organisation,available,70,12000\n`;
  await page.getByLabel('Spreadsheet', { exact: true }).setInputFiles({
    name: 'vehicles.csv',
    mimeType: 'text/csv',
    buffer: Buffer.from(csv),
  });
  await page.getByRole('button', { name: 'Preview' }).click();
  await expect(page.getByText('1 rows are ready to import.')).toBeVisible();

  await page.getByLabel('Spreadsheet to save').setInputFiles({
    name: 'vehicles.csv',
    mimeType: 'text/csv',
    buffer: Buffer.from(csv),
  });
  await page.getByRole('button', { name: 'Import', exact: true }).click();
  await expect(page.getByText('Import saved.')).toBeVisible();
  await expect(page.getByText('Vehicles · 1 rows', { exact: true })).toBeVisible();

  await page.getByLabel('Undo reason').fill('Wrong file');
  await page.getByRole('button', { name: 'Undo import' }).click();
  await expect(page.getByText('Vehicles · 1 rows · Undone').first()).toBeVisible();
});

for (const account of [
  { email: 'clerk@example.test', twoStep: false },
  { email: 'admin@example.test', twoStep: true },
  { email: 'senior@example.test', twoStep: true },
] as const) {
  test(`${account.email} cannot open import`, async ({ page }) => {
    await signIn(page, account.email, account.twoStep);
    await expect(
      page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Import' }),
    ).toHaveCount(0);
    await page.goto('/import');
    await expect(page.getByRole('heading', { name: 'Import', exact: true })).toHaveCount(0);
  });
}
