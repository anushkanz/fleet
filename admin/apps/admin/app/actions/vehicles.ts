'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { Vehicle } from '@/lib/vehicles';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

function fields(form: FormData) {
  return {
    registration_number: String(form.get('registration_number') ?? ''),
    vehicle_type: String(form.get('vehicle_type') ?? ''),
    vehicle_group: String(form.get('vehicle_group') ?? ''),
    fuel_type: String(form.get('fuel_type') ?? ''),
    ownership: String(form.get('ownership') ?? ''),
    status: String(form.get('status') ?? ''),
    tank_size: Number(form.get('tank_size') ?? 0),
    current_mileage: Number(form.get('current_mileage') ?? 0),
  };
}

export async function createVehicleAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  let id = '';
  try {
    const api = await staffApi();
    const created = await api<{ vehicle: Vehicle }>('POST', '/vehicles', fields(form));
    id = created.vehicle.id;
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/vehicles');
  redirect(`/vehicles/${id}?done=created`);
}

export async function updateVehicleAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ vehicle: Vehicle }>('PATCH', `/vehicles/${id}`, fields(form));
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/vehicles');
  revalidatePath(`/vehicles/${id}`);
  redirect(`/vehicles/${id}?done=updated`);
}

export async function cancelVehicleAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/vehicles/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/vehicles');
  revalidatePath(`/vehicles/${id}`);
  redirect(`/vehicles/${id}?done=cancelled`);
}
