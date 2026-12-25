import { expect, test } from '@playwright/test';
import { revealStaffNav } from './nav';

const wait = { timeout: 15_000 };

async function openAccount(page: import('@playwright/test').Page) {
  await page.getByRole('button', { name: /Account menu|ගිණුම් මෙනුව|கணக்கு பட்டி/ }).click();
  await page.getByRole('menuitem', { name: /Account settings|ගිණුම් සැකසුම්|கணக்கு அமைப்புகள்/ }).click();
  await expect(page.locator('#language')).toBeVisible(wait);
}

async function chooseLanguage(page: import('@playwright/test').Page, language: 'en' | 'si' | 'ta') {
  if ((await page.locator('#language').count()) === 0) await openAccount(page);
  await page.locator('#language').selectOption(language);
  const heading = language === 'si' ? 'ගිණුම' : language === 'ta' ? 'கணக்கு' : 'Account';
  await expect(page.getByRole('heading', { name: heading })).toBeVisible(wait);
  await expect(page.locator('#language')).toHaveValue(language, wait);
}

test.afterEach(async ({ page }) => {
  if ((await page.getByRole('button', { name: /Account menu|ගිණුම් මෙනුව|கணக்கு பட்டி/ }).count()) === 0)
    return;
  await openAccount(page);
  await chooseLanguage(page, 'en');
  await expect(page.locator('#language')).toHaveValue('en', wait);
});

test('a clerk can change language and review translations', async ({ page }) => {
  await page.goto('/sign-in');
  await page.getByLabel('Email').fill('clerk@example.test');
  await page.getByLabel('Password').fill('password');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await expect(page.getByRole('heading', { name: 'Home' })).toBeVisible(wait);

  await chooseLanguage(page, 'si');
  await page.goto('/');
  await expect(page.getByRole('heading', { name: 'මුල් පිටුව' })).toBeVisible(wait);
  await (await revealStaffNav(page)).getByRole('link', { name: 'පරිවර්තන' }).click();
  await expect(page.getByRole('heading', { name: 'පරිවර්තන' })).toBeVisible(wait);
  await page.getByLabel('සොයන්න').fill('Home');
  await page.getByRole('button', { name: 'පෙරහන' }).click();
  await expect(page.getByText('Home', { exact: true }).first()).toBeVisible(wait);

  await chooseLanguage(page, 'en');
  await page.goto('/translations?q=Home');
  await expect(page.getByRole('heading', { name: 'Translations' })).toBeVisible(wait);
  await expect(page.getByText('Home', { exact: true }).first()).toBeVisible(wait);
});
