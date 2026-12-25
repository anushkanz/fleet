'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { ClosedMonth } from '@/lib/months';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function closeMonthAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ month: ClosedMonth }>('POST', '/months/close', {
      year: Number(form.get('year') ?? ''),
      month: Number(form.get('month') ?? ''),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }

  revalidatePath('/months');
  redirect('/months?done=closed');
}

export async function reopenMonthAction(id: string): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ month: ClosedMonth }>('POST', `/months/${id}/reopen`);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }

  revalidatePath('/months');
  redirect('/months?done=reopened');
}
