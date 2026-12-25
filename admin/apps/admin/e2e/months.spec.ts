import { expect, test } from '@playwright/test';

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

function colomboToday(): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Colombo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date());
}

const monthNames = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
];

test('a transport manager can close a month and a senior manager can see later changes', async ({
  page,
}, testInfo) => {
  const registration = `WP MON ${testInfo.project.name}`;
  const description = `Month parking ${testInfo.project.name}`;
  const late = `Late parking ${testInfo.project.name}`;
  const lateReason = `Invoice arrived after close ${testInfo.project.name}`;
  const today = colomboToday();
  const year = today.slice(0, 4);
  const monthIndex = Number(today.slice(5, 7)) - 1;
  const monthName = monthNames[monthIndex] ?? 'December';

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Expenses' })
    .click();
  await page.locator('#expense-vehicle').selectOption({ label: registration });
  await page.getByLabel('Category').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description').fill(description);
  await page.getByLabel('Amount LKR').fill('1500.00');
  await page.getByLabel('Supplier').selectOption({ label: 'City Fuel' });
  await page.getByRole('button', { name: 'Save expense' }).click();
  await expect(page.getByText('Expense saved.')).toBeVisible();
  await page.getByRole('link', { name: new RegExp(description) }).click();
  await page.getByRole('button', { name: 'Review' }).click();
  await expect(page.getByText('Expense reviewed.')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Months' })
    .click();
  await expect(page.getByRole('heading', { name: 'Months', exact: true })).toBeVisible();
  await page.getByLabel('Year').fill(year);
  await page.getByLabel('Month', { exact: true }).selectOption({ label: monthName });
  await page.getByRole('button', { name: 'Close month' }).click();
  await expect(page.getByText('Month closed.')).toBeVisible();
  await expect(page.getByText(`${monthName} ${year} · Closed`)).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Expenses' })
    .click();
  await page.locator('#expense-vehicle').selectOption({ label: registration });
  await page.getByLabel('Category').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description').fill(late);
  await page.getByLabel('Amount LKR').fill('800.00');
  await page.getByLabel('Supplier').selectOption({ label: 'City Fuel' });
  await page
    .locator('form')
    .filter({ has: page.getByRole('button', { name: 'Save expense' }) })
    .getByLabel('Reason')
    .fill(lateReason);
  await page.getByRole('button', { name: 'Save expense' }).click();
  await expect(page.getByText('Expense saved.')).toBeVisible();

  await page.getByRole('button', { name: 'Sign out' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();
  await signIn(page, 'senior@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Months' })
    .click();
  await expect(page.getByRole('heading', { name: 'Months', exact: true })).toBeVisible();
  await expect(page.getByRole('button', { name: 'Close month' })).toHaveCount(0);
  await expect(page.getByText(lateReason)).toBeVisible();
});

test('a clerk cannot open months', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page.goto('/months');
  await expect(page.getByRole('heading', { name: 'Months', exact: true })).toHaveCount(0);
});
