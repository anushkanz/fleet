'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { staffApi } from '@/lib/api';

export async function markDriverLeaveAction(driverId: string, notWorking: boolean): Promise<void> {
  const api = await staffApi();
  await api('POST', `/drivers/${driverId}/${notWorking ? 'not-working' : 'working'}`);
  revalidatePath('/jobs');
  revalidatePath('/jobs/new');
}

export async function markDriverLeaveFormAction(form: FormData): Promise<void> {
  const driverId = String(form.get('driver') ?? '');
  const notWorking = String(form.get('not_working') ?? '') === '1';
  try {
    await markDriverLeaveAction(driverId, notWorking);
  } catch (error) {
    if (error instanceof ApiError) {
      return;
    }
    throw error;
  }
}
