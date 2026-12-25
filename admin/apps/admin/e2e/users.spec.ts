import { expect, test } from '@playwright/test';
import { revealStaffNav } from './nav';

async function signInAdmin(page: import('@playwright/test').Page) {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('admin@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.getByLabel('Two-step code').fill('123456');
  await page.getByRole('button', { name: 'Continue' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
}

test('an administrator can list, create, edit, deactivate and reactivate a user', async ({
  page,
}, testInfo) => {
  const created = `Jordan New ${testInfo.project.name}`;
  const edited = `Jordan Edited ${testInfo.project.name}`;
  const email = `jordan.${testInfo.project.name}@example.test`;

  await signInAdmin(page);
  await (await revealStaffNav(page)).getByRole('link', { name: 'Users' }).click();
  await expect(page.getByRole('heading', { name: 'Users' })).toBeVisible();
  await expect(page.getByText('Casey Clerk')).toBeVisible();
  await expect(page.getByText('Only a super admin can manage this account.')).toBeVisible();

  await page.getByRole('link', { name: 'Create user' }).click();
  await page.getByLabel('Name').fill(created);
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Role').selectOption('clerk');
  await page.getByRole('button', { name: 'Create user' }).click();
  await expect(page.getByText('User created. A set-password link was emailed.')).toBeVisible();
  await expect(page.getByText(created)).toBeVisible();

  await page
    .getByRole('listitem')
    .filter({ hasText: created })
    .getByRole('link', { name: 'Edit' })
    .click();
  await page.getByLabel('Name').fill(edited);
  await page.getByRole('button', { name: 'Save changes' }).click();
  await expect(page.getByText('User updated.')).toBeVisible();
  await expect(page.getByText(edited)).toBeVisible();

  await page
    .getByRole('listitem')
    .filter({ hasText: edited })
    .getByRole('link', { name: 'Edit' })
    .click();
  await page.getByRole('button', { name: 'Resend invitation' }).click();
  await expect(page.getByText('Invitation sent again.')).toBeVisible();

  await page.getByLabel('Reason').fill('Left the office');
  await page.getByRole('button', { name: 'Deactivate' }).click();
  await expect(page.getByText('User deactivated.')).toBeVisible();
  await expect(
    page.getByRole('listitem').filter({ hasText: edited }).getByText('Deactivated'),
  ).toBeVisible();

  await page
    .getByRole('listitem')
    .filter({ hasText: edited })
    .getByRole('link', { name: 'Edit' })
    .click();
  await page.getByRole('button', { name: 'Reactivate' }).click();
  await expect(page.getByText('User reactivated.')).toBeVisible();
});

test('a clerk cannot open the users screen', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();
  await page.goto('/users');
  await expect(page.getByRole('heading', { name: 'Users' })).toHaveCount(0);
});
