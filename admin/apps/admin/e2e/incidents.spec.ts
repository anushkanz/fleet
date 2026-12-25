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

test('a transport manager can record an incident with a fine and a claim', async ({
  page,
}, testInfo) => {
  const registration = `WP INC ${testInfo.project.name}`;
  const place = `Galle Road ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
  await createVehicle(page, registration);
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Incidents' })
    .click();
  await expect(page).toHaveURL(/\/incidents$/);
  await expect(page.getByRole('heading', { name: 'Record an incident' })).toBeVisible();
  await page.locator('#incident-vehicle').selectOption({ label: registration });
  await page.locator('#incident-driver').selectOption({ label: 'Nimal Perera' });
  await page.getByLabel('Place').fill(place);
  await page.getByLabel('Description').fill('Minor bump');
  await page.getByLabel('Police station').fill('Colombo Fort');
  await page.getByLabel('Incident file').setInputFiles({
    name: 'incident.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 incident'),
  });
  await page.getByLabel('This incident has a fine').check();
  await page.getByLabel('Fine amount LKR').fill('2500.00');
  await page.getByLabel('Issued by').selectOption('police');
  await page.getByLabel('Photo of the fine').setInputFiles({
    name: 'fine.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 fine'),
  });
  await page.getByLabel('This incident has a claim').check();
  await page.getByRole('button', { name: 'Save incident' }).click();
  await expect(page.getByText('Incident saved.')).toBeVisible();
  await expect(page.getByText(place)).toBeVisible();
  await page.getByRole('button', { name: 'Mark fine paid' }).click();
  await expect(page.getByText('Fine marked paid.')).toBeVisible();
  await page.getByRole('button', { name: 'Mark claim claimed' }).click();
  await expect(page.getByText('Claim marked claimed.')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Vehicles' })
    .click();
  await expect(page.getByRole('heading', { name: 'Vehicles', exact: true })).toBeVisible();
  await page.getByLabel('Search').fill(registration);
  await page.getByRole('button', { name: 'Filter' }).click();
  await expect(page.getByText(registration)).toBeVisible();
  await page.getByRole('link', { name: 'Open' }).click();
  await expect(page.getByRole('heading', { name: 'Incidents' })).toBeVisible();
  await expect(page.getByRole('link', { name: new RegExp(place) })).toBeVisible();
});

test('a clerk can open incidents', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Incidents' })
    .click();
  await expect(page.getByRole('heading', { name: 'Incidents', exact: true })).toBeVisible();
});

test('an administrator cannot open incidents', async ({ page }) => {
  await signIn(page, 'admin@example.test');
  await page.goto('/incidents');
  await expect(page.getByRole('heading', { name: 'Incidents', exact: true })).toHaveCount(0);
});
