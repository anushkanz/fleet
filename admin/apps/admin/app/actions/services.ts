'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { ServicePlan, ServiceRecord, ServiceTypePlan } from '@/lib/services';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function createServiceTypePlanAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ service_type_plan: ServiceTypePlan }>('POST', '/service-type-plans', {
      vehicle_type: String(form.get('vehicle_type') ?? ''),
      name: String(form.get('name') ?? ''),
      interval_km: Number(form.get('interval_km') ?? 0),
      interval_months: Number(form.get('interval_months') ?? 0),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/services');
  revalidatePath('/');
  redirect('/services?done=type');
}

export async function cancelServiceTypePlanAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/service-type-plans/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/services');
  redirect('/services?done=type-cancelled');
}

export async function createServicePlanAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api<{ service_plan: ServicePlan }>('POST', '/service-plans', {
      vehicle: String(form.get('vehicle') ?? ''),
      name: String(form.get('name') ?? ''),
      interval_km: Number(form.get('interval_km') ?? 0),
      interval_months: Number(form.get('interval_months') ?? 0),
      last_serviced_on: String(form.get('last_serviced_on') ?? ''),
      last_serviced_mileage: Number(form.get('last_serviced_mileage') ?? 0),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/services');
  revalidatePath('/');
  redirect('/services?done=plan');
}

export async function cancelServicePlanAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/service-plans/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/services');
  redirect('/services?done=plan-cancelled');
}

export async function createServiceRecordAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    const created = await api<{ service_record: ServiceRecord }>('POST', '/service-records', {
      plan: String(form.get('plan') ?? ''),
      serviced_on: String(form.get('serviced_on') ?? ''),
      mileage: Number(form.get('mileage') ?? 0),
      work_done: String(form.get('work_done') ?? ''),
    });
    revalidatePath('/services');
    revalidatePath('/');
    redirect(`/services/${created.service_record.id}?done=recorded`);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function cancelServiceRecordAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/service-records/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/services');
  revalidatePath(`/services/${id}`);
  redirect(`/services/${id}?done=cancelled`);
}
