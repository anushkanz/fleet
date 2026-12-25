import { expect, test } from '@playwright/test';
import { revealStaffNav, signOut } from './nav';

async function signIn(
  page: import('@playwright/test').Page,
  email:
    'manager@example.test' | 'clerk@example.test' | 'admin@example.test' | 'senior@example.test',
) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  if (email === 'admin@example.test' || email === 'senior@example.test') {
    await page.getByLabel('Two-step code').fill('123456');
    await page.getByRole('button', { name: 'Continue' }).click();
  }
  await expect(
    page.getByRole('heading', { name: email === 'senior@example.test' ? 'Reports' : 'Home' }),
  ).toBeVisible();
}

test('a senior manager can view reports, open a total, and cannot change records', async ({
  page,
}) => {
  await signIn(page, 'senior@example.test');
  await expect(page.getByRole('heading', { name: 'Reports' })).toBeVisible();
  await expect(
    page.getByRole('heading', { name: 'This period compared with the previous period' }),
  ).toBeVisible();
  await expect(page.getByRole('link', { name: 'Fuel price per litre LKR: 30.88' })).toBeVisible();
  await expect(page.getByRole('button', { name: 'Save expense' })).toHaveCount(0);
  await expect(page.getByRole('button', { name: 'Review' })).toHaveCount(0);

  await page.getByRole('link', { name: 'Trips: 1' }).click();
  await expect(page.getByRole('heading', { name: 'Trips behind the total' })).toBeVisible();
  await expect(page.getByText('2026-12-12 · WP CAB-1234 · Nimal Perera · 40 km')).toBeVisible();

  await page.getByRole('link', { name: 'Expenses with invoice LKR: 1000.00' }).click();
  await expect(page.getByRole('heading', { name: 'Expenses with invoice' })).toBeVisible();
  await page.getByRole('link', { name: 'Open invoice' }).click();
  await expect(page.getByRole('heading', { name: 'Invoice', exact: true })).toBeVisible();
  await expect(page.getByText('INV-100')).toBeVisible();
});

test('a senior manager can switch report charts and keep the chart type', async ({ page }) => {
  await signIn(page, 'senior@example.test');
  await expect(page.getByRole('group', { name: 'Chart type' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Bar' })).toBeVisible();
  await page.getByRole('link', { name: 'Column' }).click();
  await expect(page).toHaveURL(/chart=column/);
  await expect(
    page.getByRole('img', { name: 'This period compared with the previous period' }),
  ).toBeVisible();

  await page.getByRole('link', { name: 'Pie' }).click();
  await expect(page).toHaveURL(/chart=pie/);
  await expect(page.getByRole('img', { name: 'Expense total LKR' })).toBeVisible();
  await expect(page.getByText('Expenses with invoice LKR: 1000.00 (21%)')).toBeVisible();

  await page.getByRole('button', { name: 'Show report' }).click();
  await expect(page).toHaveURL(/chart=pie/);
  await expect(page.getByRole('img', { name: 'Expense total LKR' })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Vehicles' })
    .click();
  await expect(page).toHaveURL(/chart=pie/);
  await expect(page.getByRole('heading', { name: 'Vehicle reports' })).toBeVisible();
  await expect(page.getByRole('img', { name: 'Expense total LKR' })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Fuel use' })
    .click();
  await expect(page.getByRole('heading', { name: 'Fuel use report' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Pie' })).toHaveCount(0);
  await expect(page.getByRole('link', { name: 'Bar' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Column' })).toBeVisible();
});

test('a transport manager can open every report', async ({ page }) => {
  await signIn(page, 'manager@example.test');
  await (await revealStaffNav(page)).getByRole('link', { name: 'Reports' }).click();
  await expect(page.getByRole('heading', { name: 'Reports' })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Vehicles' })
    .click();
  await expect(page.getByRole('heading', { name: 'Vehicle reports' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'WP CAB-1234' })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Groups' })
    .click();
  await expect(page.getByRole('heading', { name: 'Group reports' })).toBeVisible();
  await expect(page.getByRole('cell', { name: 'Colombo' })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Drivers' })
    .click();
  await expect(page.getByRole('heading', { name: 'Driver reports' })).toBeVisible();
  await page.getByRole('link', { name: 'Trips: 1' }).click();
  await expect(page.getByText('2026-12-12 · WP CAB-1234 · Nimal Perera · 40 km')).toBeVisible();
  await expect(page.getByText('2026-12-12 · Galle Road · Minor bump')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Expenses' })
    .click();
  await expect(page.getByRole('heading', { name: 'Expense reports' })).toBeVisible();
  await page.getByRole('link', { name: 'Expense total LKR: 4750.50' }).click();
  await expect(page.getByRole('heading', { name: 'Expenses behind the total' })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Fuel use' })
    .click();
  await expect(page.getByRole('heading', { name: 'Fuel use report' })).toBeVisible();
  await expect(page.getByText('2026-12-14 · WP CAB-1234 · 40.00 L · 5.00 km/L')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Renewals' })
    .click();
  await expect(page.getByRole('heading', { name: 'Renewals due' })).toBeVisible();
  await expect(
    page.getByText('WP CAB-1234 · insurance · INS-SOON · expires 2026-12-30'),
  ).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Reports' })
    .getByRole('link', { name: 'Vehicle use' })
    .click();
  await expect(page.getByRole('heading', { name: 'Vehicle use report' })).toBeVisible();
  await expect(page.getByRole('cell', { name: 'WP CAB-1234' })).toBeVisible();
});

test('a senior manager can export a report and download the file', async ({ page }) => {
  await signIn(page, 'senior@example.test');
  await expect(page.getByRole('heading', { name: 'Export', exact: true })).toBeVisible();
  await page.getByLabel('Export format').selectOption('pdf');
  await page.getByLabel('Include charts').uncheck();
  await page.getByRole('button', { name: 'Export' }).click();
  await expect(
    page.getByText('The export has started. Download it here when it is ready.'),
  ).toBeVisible();
  await expect(page.getByRole('heading', { name: 'Your exports' })).toBeVisible();
  await expect(page.getByText('Fleet summary · PDF').first()).toBeVisible();
  await expect(page.getByRole('link', { name: 'Download' }).first()).toBeVisible();

  const download = page.waitForEvent('download');
  await page.getByRole('link', { name: 'Download' }).first().click();
  const file = await download;
  expect(file.suggestedFilename()).toMatch(/\.pdf$/);
});

test('a clerk and an administrator cannot open reports', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page.goto('/reports');
  await expect(page.getByRole('heading', { name: 'Reports', exact: true })).toHaveCount(0);
  await signOut(page);
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();

  await signIn(page, 'admin@example.test');
  await page.goto('/reports');
  await expect(page.getByRole('heading', { name: 'Reports', exact: true })).toHaveCount(0);
});
