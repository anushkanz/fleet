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

test('a transport manager can fit and replace a tyre', async ({ page }, testInfo) => {
  const registration = `WP TYR ${testInfo.project.name}`;
  const position = `Front left ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Tyres' })
    .click();
  await expect(
    page.getByRole('heading', { name: 'Tyres and batteries', exact: true }),
  ).toBeVisible();

  await page.getByLabel('Vehicle', { exact: true }).selectOption({ label: registration });
  await page.getByLabel('Kind').selectOption('tyre');
  await page.getByLabel('Fitted date', { exact: true }).fill('2026-12-24');
  await page.getByLabel('Fitted mileage', { exact: true }).fill('12000');
  await page.getByLabel('Position').fill(position);
  await page.getByLabel('Life km').fill('40000');
  await page.getByLabel('Life months').fill('36');
  await page.getByRole('button', { name: 'Save tyre or battery' }).click();
  await expect(page.getByText('Tyre or battery saved.')).toBeVisible();
  await expect(page.getByText(position)).toBeVisible();

  await page.getByLabel('Fitted date', { exact: true }).fill('2026-12-24');
  await page.getByLabel('Fitted mileage', { exact: true }).fill('12000');
  await page.getByLabel('Life km').fill('40000');
  await page.getByLabel('Life months').fill('36');
  await page.getByRole('button', { name: 'Save replacement' }).click();
  await expect(page.getByText('Replacement saved.')).toBeVisible();
});

test('a clerk can open tyres', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Tyres' })
    .click();
  await expect(
    page.getByRole('heading', { name: 'Tyres and batteries', exact: true }),
  ).toBeVisible();
});

test('an administrator cannot open tyres', async ({ page }) => {
  await signIn(page, 'admin@example.test');
  await page.goto('/tyres');
  await expect(page.getByRole('heading', { name: 'Tyres and batteries', exact: true })).toHaveCount(
    0,
  );
});
