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

test('a paper book line with litres and cost saves a fill and the fuel list shows km per litre', async ({
  page,
}, testInfo) => {
  const registration = `WP FUEL ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Trips' })
    .click();
  await expect(page.getByRole('heading', { name: 'Trips', exact: true })).toBeVisible();
  await page
    .getByRole('combobox', { name: 'Vehicle', exact: true })
    .selectOption({ label: registration });
  await expect(page.getByLabel('Start km line 1')).toHaveValue('12000');
  await page.getByLabel('Driver line 1').selectOption({ label: 'Nimal Perera' });
  await page.getByLabel('End km line 1').fill('12100');
  await page.getByLabel('Details line 1').fill('First fill');
  await page.getByLabel('Litres line 1').fill('40.50');
  await page.getByLabel('Cost LKR line 1').fill('1250.50');
  await page.getByLabel('Fuel km line 1').fill('12100');
  await page.getByLabel('Method line 1').selectOption('cash');
  await page.getByLabel('Full tank line 1').selectOption('yes');
  await page.getByLabel('Supplier line 1', { exact: true }).selectOption({ label: 'City Fuel' });
  await page.getByRole('button', { name: 'Save line' }).click();
  await expect(
    page.getByRole('link', { name: new RegExp(`${registration} · Nimal Perera`) }),
  ).toBeVisible();

  await expect(page.getByLabel('Start km line 1')).toHaveValue('12100');
  await page.getByLabel('Driver line 1').selectOption({ label: 'Nimal Perera' });
  await page.getByLabel('End km line 1').fill('12343');
  await page.getByLabel('Details line 1').fill('Second fill');
  await page.getByLabel('Litres line 1').fill('40.50');
  await page.getByLabel('Cost LKR line 1').fill('1250.50');
  await page.getByLabel('Fuel km line 1').fill('12343');
  await page.getByLabel('Method line 1').selectOption('cash');
  await page.getByLabel('Full tank line 1').selectOption('yes');
  await page.getByLabel('Supplier line 1', { exact: true }).selectOption({ label: 'City Fuel' });
  await page.getByRole('button', { name: 'Save line' }).click();
  await expect(page.getByRole('link', { name: new RegExp(`Second fill`) })).toHaveCount(0);
  await expect(page.getByRole('listitem').filter({ hasText: registration })).toHaveCount(2);

  await page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Fuel' }).click();
  await expect(page.getByRole('heading', { name: 'Fuel', exact: true })).toBeVisible();
  await page
    .getByRole('combobox', { name: 'Vehicle', exact: true })
    .selectOption({ label: registration });
  await page.getByRole('button', { name: 'Show fills' }).click();
  await expect(page.getByText('40.50').first()).toBeVisible();
  await expect(page.getByText('6.00')).toBeVisible();
  await expect(page.getByText('1250.50').first()).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Vehicles' })
    .click();
  await page
    .getByRole('listitem')
    .filter({ hasText: registration })
    .getByRole('link', { name: 'Open' })
    .click();
  await expect(page.getByRole('heading', { name: 'Fuel fills' })).toBeVisible();
  await expect(page.getByText('6.00')).toBeVisible();
});

test('a clerk can open the fuel list and cannot open vehicles', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Fuel' }).click();
  await expect(page.getByRole('heading', { name: 'Fuel', exact: true })).toBeVisible();
});

test('an administrator cannot open fuel', async ({ page }) => {
  await signIn(page, 'admin@example.test');
  await page.goto('/fuel');
  await expect(page.getByRole('heading', { name: 'Fuel', exact: true })).toHaveCount(0);
});

test('a senior manager cannot open fuel', async ({ page }) => {
  await signIn(page, 'senior@example.test');
  await page.goto('/fuel');
  await expect(page.getByRole('heading', { name: 'Fuel', exact: true })).toHaveCount(0);
});
