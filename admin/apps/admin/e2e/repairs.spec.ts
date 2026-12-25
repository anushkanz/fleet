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

async function createVehicle(page: import('@playwright/test').Page, registration: string) {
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
}

test('a transport manager can open a repair, add a garage bill and close it', async ({
  page,
}, testInfo) => {
  const registration = `WP REP ${testInfo.project.name}`;
  const work = `Brake pads ${testInfo.project.name}`;
  const invoiceNumber = `GAR-${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Repairs' })
    .click();
  await expect(page.getByRole('heading', { name: 'Repairs', exact: true })).toBeVisible();
  await page.getByLabel('Vehicle', { exact: true }).selectOption({ label: registration });
  await page.getByLabel('Garage').selectOption({ label: 'Harbour Garage' });
  await page.getByLabel('Work done').fill(work);
  await page.getByLabel('Parts').fill('Front pads');
  await page.getByRole('button', { name: 'Open repair' }).click();
  await expect(page.getByText('Repair opened.')).toBeVisible();
  await expect(page.getByText('This repair is open. The vehicle is unavailable.')).toBeVisible();

  await page.getByLabel('Supplier').selectOption({ label: 'City Fuel' });
  await page.getByLabel('Invoice number').fill(invoiceNumber);
  await page.getByLabel('Category').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description').fill(work);
  await page.getByLabel('Amount LKR').fill('450.00');
  await page.getByLabel('Invoice file').setInputFiles({
    name: 'garage.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 garage'),
  });
  await page.getByRole('button', { name: 'Save garage bill' }).click();
  await expect(page.getByText('Garage bill saved.')).toBeVisible();
  await expect(page.getByText(invoiceNumber)).toBeVisible();

  await page.getByRole('button', { name: 'Close repair' }).click();
  await expect(page.getByText('Repair closed.')).toBeVisible();
});

test('a clerk can open repairs', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Repairs' })
    .click();
  await expect(page.getByRole('heading', { name: 'Repairs', exact: true })).toBeVisible();
});

test('an administrator cannot open repairs', async ({ page }) => {
  await signIn(page, 'admin@example.test');
  await page.goto('/repairs');
  await expect(page.getByRole('heading', { name: 'Repairs', exact: true })).toHaveCount(0);
});
