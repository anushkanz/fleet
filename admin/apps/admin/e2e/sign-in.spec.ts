import { expect, test } from '@playwright/test';

test('a clerk can sign in and only sees clerk screens', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();

  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await expect(
    page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Trips' }),
  ).toBeVisible();
  await expect(
    page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Users' }),
  ).toHaveCount(0);
  await expect(
    page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'History' }),
  ).toHaveCount(0);

  const cookies = await page.context().cookies();
  const token = cookies.find((cookie) => cookie.name === 'fleet_token');
  expect(token?.httpOnly).toBe(true);
  expect(await page.evaluate(() => window.localStorage.length + window.sessionStorage.length)).toBe(
    0,
  );
});

test('an administrator finishes two-step setup and sees user screens', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('admin@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();

  await expect(page.getByRole('heading', { name: 'Two-step login' })).toBeVisible();
  await page.getByLabel('Two-step code').fill('123456');
  await page.getByRole('button', { name: 'Continue' }).click();

  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await expect(
    page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Users' }),
  ).toBeVisible();
  await expect(
    page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Trips' }),
  ).toHaveCount(0);
});

test('forgot-password and set-password screens work', async ({ page }) => {
  await page.goto('/forgot-password');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByRole('button', { name: 'Send link' }).click();
  await expect(
    page.getByText('If that email is in the system, a password link has been sent.'),
  ).toBeVisible();

  await page.goto('/set-password?email=clerk@example.test&token=valid-token');
  await page.getByLabel('New password').fill('new-password');
  await page.getByLabel('Repeat password').fill('new-password');
  await page.getByRole('button', { name: 'Set password' }).click();
  await expect(page.getByRole('heading', { name: 'Fleet' })).toBeVisible();
});

test('a signed-out visitor is sent to sign in', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveURL(/\/sign-in$/);
});
