import { expect, test } from '@playwright/test';

test('a visitor can open help from sign in and search', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByRole('link', { name: 'Help for Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Sign in' })).toBeVisible();
  await page.getByRole('link', { name: 'Back to help' }).click();
  await page.getByLabel('Search').fill('set-password');
  await page.getByRole('button', { name: 'Search' }).click();
  await expect(page.getByRole('link', { name: 'Forgot password' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Users' })).toHaveCount(0);
});

test('an administrator can search help and open users help from the screen', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('admin@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.getByLabel('Two-step code').fill('123456');
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();

  await page
    .getByRole('navigation', { name: 'Staff' })
    .getByRole('link', { name: 'Users' })
    .click();
  await page.getByRole('link', { name: 'Help for Users' }).click();
  await expect(page.getByRole('heading', { name: 'Users' })).toBeVisible();
  await expect(page.getByText('Only a super admin can create an administrator')).toBeVisible();

  await page.getByRole('navigation', { name: 'Staff' }).getByRole('link', { name: 'Help' }).click();
  await page.getByLabel('Search').fill('second review');
  await page.getByRole('button', { name: 'Search' }).click();
  await expect(page.getByRole('listitem').getByRole('link', { name: 'Settings' })).toBeVisible();
});

test('a clerk cannot open the users help article', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await page.goto('/help/users');
  await expect(page.getByRole('heading', { name: 'Users' })).toHaveCount(0);
});
