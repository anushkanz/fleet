'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { Trip } from '@/lib/trips';

export type TripLineResult =
  | { ok: true; trip: Trip }
  | { ok: false; retryable: boolean; message: string; errors: Record<string, string[]> };

function firstError(errors: Record<string, string[]>): string {
  const first = Object.values(errors)[0]?.[0];
  return first ?? 'Check this line.';
}

export async function saveTripLineAction(input: {
  date: string;
  vehicle: string;
  driver: string;
  start_mileage: number;
  end_mileage: number;
  details: string;
  use: string;
  job?: string;
  mismatch_reason?: string;
  photo?: string;
  reason?: string;
  idempotencyKey: string;
}): Promise<TripLineResult> {
  try {
    const api = await staffApi();
    const created = await api<{ trip: Trip }>(
      'POST',
      '/trips',
      {
        date: input.date,
        vehicle: input.vehicle,
        driver: input.driver,
        start_mileage: input.start_mileage,
        end_mileage: input.end_mileage,
        details: input.details,
        use: input.use,
        job: input.job || null,
        mismatch_reason: input.mismatch_reason || null,
        photo: input.photo || null,
        reason: input.reason || null,
      },
      { 'Idempotency-Key': input.idempotencyKey },
    );
    revalidatePath('/trips');
    return { ok: true, trip: created.trip };
  } catch (error) {
    if (error instanceof ApiError) {
      return {
        ok: false,
        retryable: error.code === 'unreachable' || error.status === 503,
        message: firstError(error.errors) || error.message,
        errors: error.errors,
      };
    }
    throw error;
  }
}

export async function updateTripAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ trip: Trip }>('PATCH', `/trips/${id}`, {
      date: String(form.get('date') ?? ''),
      vehicle: String(form.get('vehicle') ?? ''),
      driver: String(form.get('driver') ?? ''),
      start_mileage: Number(form.get('start_mileage') ?? ''),
      end_mileage: Number(form.get('end_mileage') ?? ''),
      details: String(form.get('details') ?? ''),
      use: String(form.get('use') ?? ''),
      job: String(form.get('job') ?? '') || null,
      mismatch_reason: String(form.get('mismatch_reason') ?? '') || null,
      photo: String(form.get('photo') ?? '') || null,
      reason: String(form.get('reason') ?? '').trim() || null,
    });
  } catch (error) {
    if (error instanceof ApiError) return error.message;
    throw error;
  }
  revalidatePath('/trips');
  revalidatePath(`/trips/${id}`);
  redirect(`/trips/${id}?done=updated`);
}

export async function cancelTripAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/trips/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return error.message;
    throw error;
  }
  revalidatePath('/trips');
  revalidatePath(`/trips/${id}`);
  redirect(`/trips/${id}?done=cancelled`);
}

export async function reviewTripAction(id: string): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/trips/${id}/review`);
  } catch (error) {
    if (error instanceof ApiError) return error.message;
    throw error;
  }
  revalidatePath('/trips');
  revalidatePath(`/trips/${id}`);
  redirect(`/trips/${id}?done=reviewed`);
}
