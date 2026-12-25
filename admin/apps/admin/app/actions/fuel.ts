'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { staffApi } from '@/lib/api';
import type { FuelFill } from '@/lib/fuel';

export type FuelLineResult =
  | { ok: true; fuel: FuelFill }
  | { ok: false; retryable: boolean; message: string; errors: Record<string, string[]> };

function firstError(errors: Record<string, string[]>): string {
  const first = Object.values(errors)[0]?.[0];
  return first ?? 'Check this fill.';
}

export async function saveFuelFillAction(input: {
  date: string;
  vehicle: string;
  mileage: number;
  litres: string;
  cost: number;
  full_tank: boolean;
  method: string;
  card_last_four?: string;
  coupon_code?: string;
  supplier?: string;
  supplier_name?: string;
  reason?: string;
}): Promise<FuelLineResult> {
  try {
    const api = await staffApi();
    const created = await api<{ fuel: FuelFill }>('POST', '/fuel', {
      date: input.date,
      vehicle: input.vehicle,
      mileage: input.mileage,
      litres: input.litres,
      cost: input.cost,
      full_tank: input.full_tank,
      method: input.method,
      card_last_four: input.method === 'card' ? (input.card_last_four ?? null) : null,
      coupon_code: input.method === 'coupon' ? (input.coupon_code ?? null) : null,
      supplier: input.supplier || null,
      supplier_name: input.supplier_name?.trim() || null,
      reason: input.reason || null,
    });
    revalidatePath('/fuel');
    revalidatePath('/trips');
    revalidatePath(`/vehicles/${input.vehicle}`);
    return { ok: true, fuel: created.fuel };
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
