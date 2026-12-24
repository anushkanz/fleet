'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { staffApi } from '@/lib/api';
import type { ListItem, Settings } from '@/lib/lists';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function createListItemAction(
  list: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ item: ListItem }>('POST', `/lists/${list}`, {
      name: String(form.get('name') ?? ''),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/lists');
  return null;
}

export async function renameListItemAction(
  list: string,
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ item: ListItem }>('PATCH', `/lists/${list}/${id}`, {
      name: String(form.get('name') ?? ''),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/lists');
  return null;
}

export async function switchListItemAction(
  list: string,
  id: string,
  active: boolean,
): Promise<void> {
  const api = await staffApi();
  await api('POST', `/lists/${list}/${id}/${active ? 'switch-on' : 'switch-off'}`);
  revalidatePath('/lists');
}

export async function saveSettingsAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const reminderDays = String(form.get('reminder_days') ?? '')
    .split(',')
    .map((part) => part.trim())
    .filter(Boolean)
    .map(Number);
  try {
    const api = await staffApi();
    await api<{ settings: Settings }>('PUT', '/settings', {
      reminder_days: reminderDays,
      daily_email_time: String(form.get('daily_email_time') ?? '') || null,
      second_review: form.get('second_review') === 'on',
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/settings');
  return 'saved';
}
