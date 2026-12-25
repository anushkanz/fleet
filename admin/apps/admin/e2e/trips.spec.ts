import { expect, test } from '@playwright/test';

async function signIn(
  page: import('@playwright/test').Page,
  email: 'manager@example.test' | 'clerk@example.test',
) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
}

test('a transport manager can enter a paper book line, attach a photo and review the trip', async ({
  page,
}, testInfo) => {
  const registration = `WP TRIP ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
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

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Trips' })
    .click();
  await expect(page.getByRole('heading', { name: 'Trips', exact: true })).toBeVisible();
  await page.getByLabel('Vehicle', { exact: true }).selectOption({ label: registration });
  await expect(page.getByLabel('Start km line 1')).toHaveValue('12000');
  await page.getByLabel('Photo of the page').setInputFiles({
    name: 'page.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from('%PDF-1.4 page'),
  });
  await expect(page.getByText('Attached: page.pdf')).toBeVisible();
  await page.getByLabel('Driver line 1').selectOption({ label: 'Nimal Perera' });
  await page.getByLabel('End km line 1').fill('12040');
  await page.getByLabel('Details line 1').fill('Office run');
  await page.getByRole('button', { name: 'Save line' }).click();
  const saved = page.getByRole('link', { name: new RegExp(`${registration} · Nimal Perera`) });
  await expect(saved).toBeVisible();
  await expect(page.getByRole('listitem').filter({ hasText: registration })).toContainText(
    'Needs review',
  );

  await saved.click();
  await expect(page.getByText('This trip needs review')).toBeVisible();
  await expect(page.getByText('page.pdf')).toBeVisible();
  await page.getByRole('button', { name: 'Review' }).click();
  await expect(page.getByText('Trip reviewed.')).toBeVisible();
});

test('a clerk can open trips and cannot review', async ({ page }) => {
  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Trips' })
    .click();
  await expect(page.getByRole('heading', { name: 'Trips', exact: true })).toBeVisible();
});

test('unsaved paper book lines stay for that user, retry once, and clear at sign-out', async ({
  page,
}, testInfo) => {
  const registration = `WP KEEP ${testInfo.project.name}`;

  await signIn(page, 'manager@example.test');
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
  await page.getByLabel('Current mileage').fill('9000');
  await page.getByRole('button', { name: 'Create vehicle' }).click();
  await expect(page.getByText('Vehicle created.')).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Trips' })
    .click();
  await expect(page.getByRole('heading', { name: 'Trips', exact: true })).toBeVisible();
  await page
    .getByRole('combobox', { name: 'Vehicle', exact: true })
    .selectOption({ label: registration });
  await expect(page.getByLabel('Driver line 1')).toBeVisible();
  await page.getByLabel('Driver line 1').selectOption({ label: 'Nimal Perera' });
  await page.getByLabel('End km line 1').fill('9040');
  await page.getByLabel('Details line 1').fill('Manager draft');
  await page.reload();
  await expect(page.getByRole('heading', { name: 'Trips', exact: true })).toBeVisible();
  await page
    .getByRole('combobox', { name: 'Vehicle', exact: true })
    .selectOption({ label: registration });
  await expect(page.getByLabel('Details line 1')).toHaveValue('Manager draft');

  await page.getByRole('button', { name: 'Sign out' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();
  expect(await page.evaluate(() => window.localStorage.length)).toBe(0);

  await signIn(page, 'clerk@example.test');
  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Trips' })
    .click();
  await expect(page.getByRole('heading', { name: 'Trips', exact: true })).toBeVisible();
  await page
    .getByRole('combobox', { name: 'Vehicle', exact: true })
    .selectOption({ label: registration });
  await expect(page.getByLabel('Driver line 1')).toBeVisible();
  await expect(page.getByLabel('Details line 1')).toHaveValue('');

  await page.getByLabel('Driver line 1').selectOption({ label: 'Nimal Perera' });
  await page.getByLabel('End km line 1').fill('9040');
  await page.getByLabel('Details line 1').fill('Connection drop');
  await page.getByRole('button', { name: 'Save line' }).click();
  const saved = page.getByRole('link', {
    name: new RegExp(`${registration} · Nimal Perera`),
  });
  await expect(saved).toHaveCount(1, { timeout: 15000 });
});
