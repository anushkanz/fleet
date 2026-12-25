import { expect, test } from '@playwright/test';

const wait = { timeout: 15_000 };

async function chooseLanguage(page: import('@playwright/test').Page, language: 'en' | 'si' | 'ta') {
  await page.locator('#language').selectOption(language);
}

test.afterEach(async ({ page }) => {
  if ((await page.locator('#language').count()) === 0) return;
  await chooseLanguage(page, 'en');
  await expect(page.locator('#language')).toHaveValue('en', wait);
  await expect(
    page
      .getByRole('heading', { name: 'Home' })
      .or(page.getByRole('heading', { name: 'Translations' })),
  ).toBeVisible(wait);
});

test('a clerk can change language and review translations', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible(wait);

  await chooseLanguage(page, 'si');
  await expect(page.getByRole('heading', { name: 'මුල් පිටුව' })).toBeVisible(wait);
  await page
    .getByRole('navigation', { name: 'කාර්ය මණ්ඩලය' })
    .getByRole('link', { name: 'පරිවර්තන' })
    .click();
  await expect(page.getByRole('heading', { name: 'පරිවර්තන' })).toBeVisible(wait);
  await page.getByLabel('සොයන්න').fill('Home');
  await page.getByRole('button', { name: 'පෙරහන' }).click();
  await expect(page.getByText('Home', { exact: true }).first()).toBeVisible(wait);

  await chooseLanguage(page, 'en');
  await expect(page.getByRole('heading', { name: 'Translations' })).toBeVisible(wait);
  await expect(page.getByText('Home', { exact: true }).first()).toBeVisible(wait);
});
