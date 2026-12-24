'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { fromColomboInput, type Job, type JobActionState } from '@/lib/jobs';

function stateFrom(error: unknown): JobActionState {
  if (error instanceof ApiError) {
    return {
      message: error.message,
      warnings: error.errors.warnings ?? [],
    };
  }
  return { message: 'Something went wrong.', warnings: [] };
}

function fields(form: FormData) {
  return {
    purpose: String(form.get('purpose') ?? ''),
    destination: String(form.get('destination') ?? ''),
    planned_start: fromColomboInput(String(form.get('planned_start') ?? '')),
    planned_end: fromColomboInput(String(form.get('planned_end') ?? '')),
    vehicle: String(form.get('vehicle') ?? ''),
    driver: String(form.get('driver') ?? ''),
    confirm_warnings: form.get('confirm_warnings') === 'on',
  };
}

export async function createJobAction(
  _prev: JobActionState,
  form: FormData,
): Promise<JobActionState> {
  let id = '';
  try {
    const api = await staffApi();
    const created = await api<{ job: Job }>('POST', '/jobs', fields(form));
    id = created.job.id;
  } catch (error) {
    if (error instanceof ApiError) return stateFrom(error);
    throw error;
  }
  revalidatePath('/jobs');
  redirect(`/jobs/${id}?done=created`);
}

export async function updateJobAction(
  id: string,
  _prev: JobActionState,
  form: FormData,
): Promise<JobActionState> {
  try {
    const api = await staffApi();
    await api<{ job: Job }>('PATCH', `/jobs/${id}`, fields(form));
  } catch (error) {
    if (error instanceof ApiError) return stateFrom(error);
    throw error;
  }
  revalidatePath('/jobs');
  revalidatePath(`/jobs/${id}`);
  redirect(`/jobs/${id}?done=updated`);
}

export async function cancelJobAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/jobs/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return error.message;
    throw error;
  }
  revalidatePath('/jobs');
  revalidatePath(`/jobs/${id}`);
  redirect(`/jobs/${id}?done=cancelled`);
}
