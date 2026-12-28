import { expect, test } from '@playwright/test';
import { revealStaffNav } from './nav';

function colomboToday(): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Colombo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date());
}

function addColomboDays(days: number): string {
  const start = new Date(`${colomboToday()}T00:00:00+05:30`);
  start.setUTCDate(start.getUTCDate() + days);
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Colombo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(start);
}

async function signIn(
  page: import('@playwright/test').Page,
  email: 'manager@example.test' | 'clerk@example.test' | 'senior@example.test',
) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  if (email === 'senior@example.test') {
    await page.getByLabel('Two-step code').fill('123456');
    await page.getByRole('button', { name: 'Continue' }).click();
  }
}

async function createVehicle(page: import('@playwright/test').Page, registration: string) {
  await (await revealStaffNav(page)).getByRole('link', { name: 'Vehicles' }).click();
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

test('a transport manager sees today jobs, reminders, missing invoices and vehicles under repair', async ({
  page,
}, testInfo) => {
  const registration = `WP HOME ${testInfo.project.name}`;
  const purpose = `Home run ${testInfo.project.name}`;
  const description = `Home fill ${testInfo.project.name}`;
  const today = colomboToday();

  await signIn(page, 'manager@example.test');
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await createVehicle(page, registration);

  await page
    .getByRole('navigation', { name: 'Vehicle' })
    .getByRole('link', { name: 'Documents' })
    .click();
  for (const document of [
    { type: 'insurance', number: 'INS-HOME', expires: '2027-06-30' },
    { type: 'revenue_licence', number: 'REV-HOME', expires: '2027-06-30' },
    { type: 'emission_test', number: 'EMI-HOME', expires: addColomboDays(7) },
  ]) {
    await page.getByLabel('Document type').selectOption(document.type);
    await page.getByLabel('Number', { exact: true }).fill(document.number);
    await page.getByLabel('Start date', { exact: true }).fill('2026-01-01');
    await page.getByLabel('Expiry date', { exact: true }).fill(document.expires);
    await page.getByLabel('File', { exact: true }).setInputFiles({
      name: `${document.number}.pdf`,
      mimeType: 'application/pdf',
      buffer: Buffer.from('%PDF-1.4 test'),
    });
    await page.getByRole('button', { name: 'Add document' }).click();
    await expect(page.getByText(document.number)).toBeVisible();
  }

  await (await revealStaffNav(page)).getByRole('link', { name: 'Jobs' }).click();
  await page.getByRole('link', { name: 'Assign job' }).click();
  await page.getByLabel('Purpose').fill(purpose);
  await page.getByLabel('Destination').fill('Kandy');
  await page.getByLabel('Planned start').fill(`${today}T08:00`);
  await page.getByLabel('Planned end').fill(`${today}T12:00`);
  await page.locator('#vehicle').selectOption({ label: registration });
  await page.getByRole('button', { name: 'Assign job' }).click();
  await expect(page.getByText('Job assigned.')).toBeVisible();

  await (await revealStaffNav(page)).getByRole('link', { name: 'Expenses' }).click();
  await page.locator('#expense-vehicle').selectOption({ label: registration });
  await page.getByLabel('Category').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description').fill(description);
  await page.getByLabel('Amount LKR').fill('250.00');
  await page.getByLabel('Supplier').selectOption({ label: 'City Fuel' });
  await page.getByRole('button', { name: 'Save expense' }).click();
  await expect(page.getByText('Expense saved.')).toBeVisible();

  await (await revealStaffNav(page)).getByRole('link', { name: 'Repairs' }).click();
  await page.locator('#repair-vehicle').selectOption({ label: registration });
  await page.getByLabel('Garage').selectOption({ label: 'Harbour Garage' });
  await page.getByLabel('Start date').fill(today);
  await page.getByLabel('Work done').fill('Brakes');
  await page.getByLabel('Parts').fill('Pads');
  await page.getByRole('button', { name: 'Open repair' }).click();
  await expect(page.getByText('Repair opened.')).toBeVisible();

  await (await revealStaffNav(page)).getByRole('link', { name: 'Home' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet status' })).toBeVisible();
  await expect(page.locator('a[href="/vehicles?status=under_repair"]')).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Vehicles', exact: true })).toBeVisible();
  await expect(
    page
      .getByRole('heading', { name: 'Vehicles', exact: true })
      .locator('..')
      .getByRole('link', {
        name: new RegExp(registration),
      }),
  ).toBeVisible();
  await expect(page.getByRole('heading', { name: "Today's jobs" })).toBeVisible();
  await expect(page.getByRole('link', { name: new RegExp(purpose) })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Reminders' })).toBeVisible();
  await expect(page.getByText(new RegExp(`${registration} · Emission test`))).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Missing invoices' })).toBeVisible();
  await expect(page.getByRole('link', { name: new RegExp(description) })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Vehicles under repair' })).toBeVisible();
  await expect(
    page.getByRole('heading', { name: 'Vehicles under repair' }).locator('..').getByRole('link', {
      name: registration,
    }),
  ).toBeVisible();
});

test('a clerk sees today jobs, missing invoices and vehicles under repair', async ({
  page,
}, testInfo) => {
  const registration = `WP HOME ${testInfo.project.name}`;

  await signIn(page, 'clerk@example.test');
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Fleet status' })).toBeVisible();
  await expect(
    page.getByRole('heading', { name: 'Fleet status' }).locator('..').getByText('Available'),
  ).toBeVisible();
  await expect(page.getByRole('link', { name: /Available/ })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Vehicles', exact: true })).toBeVisible();
  await expect(
    page
      .getByRole('heading', { name: 'Vehicles', exact: true })
      .locator('..')
      .getByText(registration),
  ).toBeVisible();
  await expect(
    page
      .getByRole('heading', { name: 'Vehicles', exact: true })
      .locator('..')
      .getByRole('link', {
        name: new RegExp(registration),
      }),
  ).toHaveCount(0);
  await expect(page.getByRole('heading', { name: "Today's jobs" })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Missing invoices' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Vehicles under repair' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Reminders' })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'Services' })).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Tyres and batteries' })).toBeVisible();
});

test('a senior manager starts on Reports', async ({ page }) => {
  await signIn(page, 'senior@example.test');
  await expect(page.getByRole('heading', { name: 'Reports' })).toBeVisible();
  await expect(page).toHaveURL(/\/reports$/);
});
