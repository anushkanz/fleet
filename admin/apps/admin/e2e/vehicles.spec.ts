import { expect, test } from '@playwright/test';

async function signInManager(page: import('@playwright/test').Page) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('manager@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
}

test('a transport manager can list, search, filter, create and open a vehicle', async ({
  page,
}, testInfo) => {
  const registration = `WP E2E ${testInfo.project.name}`;

  await signInManager(page);
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Vehicles' })
    .click();
  await expect(page.getByRole('heading', { name: 'Vehicles' })).toBeVisible();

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
  await expect(page.getByRole('heading', { name: registration })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Vehicle' })
    .getByRole('link', { name: 'Documents' })
    .click();
  await expect(page.getByText('Documents will be added in a later issue.')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Vehicle' })
    .getByRole('link', { name: 'Details' })
    .click();
  await page.getByLabel('Current mileage').fill('12100');
  await page.getByRole('button', { name: 'Save changes' }).click();
  await expect(page.getByText('Vehicle updated.')).toBeVisible();
  await expect(page.getByText('12100 km')).toBeVisible();

  await page.getByRole('link', { name: 'Back to vehicles' }).click();
  await page.getByLabel('Search').fill(registration);
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.getByText(registration)).toBeVisible();
  await page.getByLabel('Status').selectOption('under_repair');
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.getByText('No vehicles match.')).toBeVisible();

  await page.getByLabel('Status').selectOption('');
  await page.getByRole('button', { name: 'Filter' }).click();
  await page
    .getByRole('listitem')
    .filter({ hasText: registration })
    .getByRole('link', { name: 'Open' })
    .click();
  await page.getByLabel('Reason').fill('Sold');
  await page.getByRole('button', { name: 'Cancel vehicle' }).click();
  await expect(page.getByText('Vehicle cancelled.')).toBeVisible();
  await expect(page.getByText('This vehicle is cancelled: Sold')).toBeVisible();
});

test('a clerk cannot open the vehicles screen', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await page.goto('/vehicles');
  await expect(page.getByRole('heading', { name: 'Vehicles' })).toHaveCount(0);
});
