import { expect, test } from '@playwright/test';

async function chooseLanguage(page: import('@playwright/test').Page, language: 'en' | 'si' | 'ta') {
  await page.locator('#language').selectOption(language);
}

test.afterEach(async ({ page }) => {
  if (await page.locator('#language').count()) {
    await chooseLanguage(page, 'en');
  }
});

test('a clerk can change language and review translations', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible();

  await chooseLanguage(page, 'si');
  await expect(page.getByRole('heading', { name: 'මුල් පිටුව' })).toBeVisible();
  await page
    .getByRole('navigation', { name: 'කාර්ය මණ්ඩලය' })
    .getByRole('link', { name: 'පරිවර්තන' })
    .click();
  await expect(page.getByRole('heading', { name: 'පරිවර්තන' })).toBeVisible();
  await expect(page.getByText('Home', { exact: true }).first()).toBeVisible();

  await chooseLanguage(page, 'en');
  await expect(page.getByRole('heading', { name: 'Translations' })).toBeVisible();
});
