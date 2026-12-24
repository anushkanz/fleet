'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { ManagedUser } from '@/lib/users';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function createUserAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ user: ManagedUser }>('POST', '/users', {
      name: String(form.get('name') ?? ''),
      email: String(form.get('email') ?? ''),
      role: String(form.get('role') ?? ''),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/users');
  redirect('/users?done=created');
}

export async function updateUserAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ user: ManagedUser }>('PATCH', `/users/${id}`, {
      name: String(form.get('name') ?? ''),
      email: String(form.get('email') ?? ''),
      role: String(form.get('role') ?? ''),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/users');
  redirect('/users?done=updated');
}

export async function deactivateUserAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    const reason = String(form.get('reason') ?? '').trim();
    await api('POST', `/users/${id}/deactivate`, reason ? { reason } : {});
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/users');
  redirect('/users?done=deactivated');
}

export async function reactivateUserAction(id: string): Promise<void> {
  const api = await staffApi();
  await api('POST', `/users/${id}/reactivate`);
  revalidatePath('/users');
  redirect('/users?done=reactivated');
}

export async function resendInvitationAction(id: string): Promise<void> {
  const api = await staffApi();
  await api('POST', `/users/${id}/resend-invitation`);
  revalidatePath('/users');
  redirect(`/users/${id}?done=invited`);
}
