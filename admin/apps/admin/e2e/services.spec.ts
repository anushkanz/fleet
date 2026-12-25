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

test('a transport manager can set a plan and record a service', async ({ page }, testInfo) => {
  const registration = `WP SVC ${testInfo.project.name}`;
  const plan = `Oil ${testInfo.project.name}`;
  const work = `Oil change ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Services' })
    .click();
  await expect(page.getByRole('heading', { name: 'Services', exact: true })).toBeVisible();

  await page.getByLabel('Vehicle', { exact: true }).selectOption({ label: registration });
  await page.getByLabel('Plan name').nth(1).fill(plan);
  await page.getByLabel('Interval km').nth(1).fill('5000');
  await page.getByLabel('Interval months').nth(1).fill('6');
  await page.getByLabel('Last service date').fill('2026-12-24');
  await page.getByLabel('Last service mileage').fill('12000');
  await page.getByRole('button', { name: 'Save vehicle plan' }).click();
  await expect(page.getByText('Vehicle plan saved.')).toBeVisible();
  await expect(
    page.getByRole('listitem').filter({ hasText: `${registration} · ${plan}` }),
  ).toBeVisible();

  await page.getByLabel('Service plan').selectOption({ label: `${registration} · ${plan}` });
  await page.getByLabel('Service date', { exact: true }).fill('2026-12-24');
  await page.getByLabel('Service mileage', { exact: true }).fill('12000');
  await page.getByLabel('Work done').fill(work);
  await page.getByRole('button', { name: 'Save service record' }).click();
  await expect(page.getByText('Service record saved.')).toBeVisible();
  await expect(page.getByText(work)).toBeVisible();
});

test('a clerk can open services', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Services' })
    .click();
  await expect(page.getByRole('heading', { name: 'Services', exact: true })).toBeVisible();
});

test('an administrator cannot open services', async ({ page }) => {
  await signIn(page, 'admin@example.test');
  await page.goto('/services');
  await expect(page.getByRole('heading', { name: 'Services', exact: true })).toHaveCount(0);
});
