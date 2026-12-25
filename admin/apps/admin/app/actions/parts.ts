'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { VehiclePart } from '@/lib/parts';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function createVehiclePartAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    const created = await api<{ vehicle_part: VehiclePart }>('POST', '/vehicle-parts', {
      vehicle: String(form.get('vehicle') ?? ''),
      kind: String(form.get('kind') ?? ''),
      fitted_on: String(form.get('fitted_on') ?? ''),
      fitted_mileage: Number(form.get('fitted_mileage') ?? 0),
      position: String(form.get('position') ?? ''),
      life_km: Number(form.get('life_km') ?? 0),
      life_months: Number(form.get('life_months') ?? 0),
    });
    revalidatePath('/tyres');
    revalidatePath('/');
    redirect(`/tyres/${created.vehicle_part.id}?done=fitted`);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function replaceVehiclePartAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    const created = await api<{ vehicle_part: VehiclePart }>(
      'POST',
      `/vehicle-parts/${id}/replace`,
      {
        fitted_on: String(form.get('fitted_on') ?? ''),
        fitted_mileage: Number(form.get('fitted_mileage') ?? 0),
        position: String(form.get('position') ?? ''),
        life_km: Number(form.get('life_km') ?? 0),
        life_months: Number(form.get('life_months') ?? 0),
      },
    );
    revalidatePath('/tyres');
    revalidatePath('/');
    redirect(`/tyres/${created.vehicle_part.id}?done=replaced`);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function cancelVehiclePartAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/vehicle-parts/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/tyres');
  revalidatePath(`/tyres/${id}`);
  redirect(`/tyres/${id}?done=cancelled`);
}
