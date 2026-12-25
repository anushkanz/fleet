import { expect, type Page } from '@playwright/test';

const staffNavName = /^(Staff|කාර්ය මණ්ඩලය|பணியாளர்கள்)$/;
const menuButtonName = /^(Menu|මෙනුව|பட்டி)$/;

export async function revealStaffNav(page: Page) {
  const nav = page.getByRole('navigation', { name: staffNavName });
  if (await nav.isVisible()) return nav;
  const menu = page.getByRole('button', { name: menuButtonName });
  if (await menu.isVisible()) await menu.click();
  await expect(nav).toBeVisible();
  return nav;
}

export async function signOut(page: Page) {
  await page.getByRole('button', { name: /Account menu|ගිණුම් මෙනුව|கணக்கு பட்டி/ }).click();
  await page.getByRole('menuitem', { name: /Sign out|පිටවෙන්න|வெளியேறு/ }).click();
}
