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

async function signOut(page: import('@playwright/test').Page) {
  await page.getByRole('button', { name: 'Sign out' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();
}

test('a transport manager can enter an expense and attach a missing invoice', async ({
  page,
}, testInfo) => {
  const registration = `WP EXP ${testInfo.project.name}`;
  const invoiceNumber = `EXP-${testInfo.project.name}`;
  const description = `Yard wash ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Expenses' })
    .click();
  await expect(page.getByRole('heading', { name: 'Expenses', exact: true })).toBeVisible();
  await page.getByLabel('Vehicle', { exact: true }).selectOption({ label: registration });
  await page.getByLabel('Category').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description').fill(description);
  await page.getByLabel('Amount LKR').fill('1500.00');
  await page.getByLabel('Supplier').selectOption({ label: 'City Fuel' });
  await page.getByRole('button', { name: 'Save expense' }).click();
  await expect(page.getByText('Expense saved.')).toBeVisible();
  await expect(page.getByRole('listitem').filter({ hasText: description })).toContainText(
    'Invoice missing',
  );

  await page.getByRole('checkbox', { name: new RegExp(description) }).check();
  await page.getByLabel('Invoice number').fill(invoiceNumber);
  await page.getByLabel('Invoice file').setInputFiles({
    name: 'missing.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 missing'),
  });
  await page.getByRole('button', { name: 'Save invoice' }).click();
  await expect(page.getByText('Invoice saved.')).toBeVisible();
  await expect(page.getByRole('checkbox', { name: new RegExp(description) })).toHaveCount(0);
  await expect(page.getByRole('listitem').filter({ hasText: description })).not.toContainText(
    'Invoice missing',
  );

  await page.getByRole('link', { name: new RegExp(description) }).click();
  await expect(page.getByRole('heading', { name: 'Invoice', exact: true })).toBeVisible();
  await expect(page.getByText(invoiceNumber)).toBeVisible();
  await expect(page.getByRole('button', { name: 'Open file' })).toBeVisible();
  await page.getByRole('button', { name: 'Review' }).click();
  await expect(page.getByText('Expense reviewed.')).toBeVisible();
  await page.getByRole('link', { name: 'Back to expenses' }).click();
  await page.getByRole('link', { name: 'Entered and reviewed by the same person' }).click();
  await expect(page.getByRole('link', { name: new RegExp(description) })).toBeVisible();
});

test('a clerk can enter an invoice with split lines and an attachment', async ({
  page,
}, testInfo) => {
  const registration = `WP INV ${testInfo.project.name}`;
  const invoiceNumber = `INV-${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);
  await signOut(page);

  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Invoices' })
    .click();
  await expect(page.getByRole('heading', { name: 'Invoices', exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Enter invoice' }).click();
  await page.getByLabel('Supplier').selectOption({ label: 'City Fuel' });
  await page.getByLabel('Invoice number').fill(invoiceNumber);
  await page.getByLabel('Invoice file').setInputFiles({
    name: 'invoice.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 invoice'),
  });
  await page.getByLabel('Vehicle line 1').selectOption({ label: registration });
  await page.getByLabel('Category line 1').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description line 1').fill('Service');
  await page.getByLabel('Amount LKR line 1').fill('800.00');
  await page.getByRole('button', { name: 'Add line' }).click();
  await page.getByLabel('Vehicle line 2').selectOption({ label: registration });
  await page.getByLabel('Category line 2').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description line 2').fill('Parts');
  await page.getByLabel('Amount LKR line 2').fill('200.00');
  await page.getByRole('button', { name: 'Save invoice' }).click();
  await expect(page.getByText('Invoice saved.')).toBeVisible();
  await page.getByRole('link', { name: new RegExp(invoiceNumber) }).click();
  await expect(page.getByText('Service')).toBeVisible();
  await expect(page.getByText('Parts')).toBeVisible();
  await expect(page.getByText('1000.00')).toBeVisible();
  await page.getByRole('button', { name: 'Open file' }).click();
});

test('a clerk can open expenses', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Expenses' })
    .click();
  await expect(page.getByRole('heading', { name: 'Expenses', exact: true })).toBeVisible();
  await expect(
    page.getByRole('link', { name: 'Entered and reviewed by the same person' }),
  ).toBeVisible();
});

test('a clerk cannot review an expense', async ({ page }, testInfo) => {
  const registration = `WP REV ${testInfo.project.name}`;
  const description = `Clerk fill ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);
  await signOut(page);

  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Expenses' })
    .click();
  await page.getByLabel('Vehicle', { exact: true }).selectOption({ label: registration });
  await page.getByLabel('Category').selectOption({ label: 'Fuel' });
  await page.getByLabel('Description').fill(description);
  await page.getByLabel('Amount LKR').fill('400.00');
  await page.getByLabel('Supplier').selectOption({ label: 'City Fuel' });
  await page.getByRole('button', { name: 'Save expense' }).click();
  await expect(page.getByText('Expense saved.')).toBeVisible();
  await page.getByRole('link', { name: new RegExp(description) }).click();
  await expect(page.getByText('Invoice missing.')).toBeVisible();
  await expect(page.getByRole('button', { name: 'Review' })).toHaveCount(0);
});

test('a senior manager can open invoices and cannot enter one', async ({ page }) => {
  await signIn(page, 'senior@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Invoices' })
    .click();
  await expect(page.getByRole('heading', { name: 'Invoices', exact: true })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Enter invoice' })).toHaveCount(0);
  await expect(
    page.getByRole('link', { name: 'Entered and reviewed by the same person' }),
  ).toBeVisible();
  await page.goto('/invoices/new');
  await expect(page.getByRole('heading', { name: 'Enter invoice' })).toHaveCount(0);
});

test('an administrator cannot open expenses or invoices', async ({ page }) => {
  await signIn(page, 'admin@example.test');
  await page.goto('/expenses');
  await expect(page.getByRole('heading', { name: 'Expenses', exact: true })).toHaveCount(0);
  await page.goto('/invoices');
  await expect(page.getByRole('heading', { name: 'Invoices', exact: true })).toHaveCount(0);
});

test('a transport manager cannot open invoices', async ({ page }) => {
  await signIn(page, 'manager@example.test');
  await page.goto('/invoices');
  await expect(page.getByRole('heading', { name: 'Invoices', exact: true })).toHaveCount(0);
});

test('a senior manager cannot open expenses', async ({ page }) => {
  await signIn(page, 'senior@example.test');
  await page.goto('/expenses');
  await expect(page.getByRole('heading', { name: 'Expenses', exact: true })).toHaveCount(0);
});
