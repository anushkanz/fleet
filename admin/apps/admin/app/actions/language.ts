'use server';

import { revalidatePath } from 'next/cache';
import { cookies } from 'next/headers';
import { staffApi } from '@/lib/api';
import { isStaffLanguage } from '@/lib/languages';
import { USER_COOKIE, readUser, sessionCookie } from '@/lib/session';

export async function changeLanguageAction(form: FormData): Promise<void> {
  const language = String(form.get('language') ?? '');
  if (!isStaffLanguage(language)) return;
  const user = await readUser();
  if (!user) return;
  const api = await staffApi();
  await api('PUT', '/language', { language });
  const jar = await cookies();
  jar.set(USER_COOKIE, JSON.stringify({ ...user, language }), sessionCookie);
  revalidatePath('/', 'layout');
}

export async function saveTranslationAction(form: FormData): Promise<void> {
  const locale = String(form.get('locale') ?? '');
  const key = String(form.get('key') ?? '');
  const value = String(form.get('value') ?? '').trim();
  if ((locale !== 'si' && locale !== 'ta') || key === '' || value === '') return;
  const api = await staffApi();
  await api('PUT', '/translations', { locale, key, value });
  revalidatePath('/translations');
  revalidatePath('/', 'layout');
}
