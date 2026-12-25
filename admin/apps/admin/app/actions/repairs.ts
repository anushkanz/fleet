'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { uploadFileAction } from '@/app/actions/files';
import { staffApi } from '@/lib/api';
import { costCentsFromRupees } from '@/lib/fuel';
import type { Invoice } from '@/lib/expenses';
import type { Repair } from '@/lib/repairs';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function createRepairAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    const created = await api<{ repair: Repair }>('POST', '/repairs', {
      vehicle: String(form.get('vehicle') ?? ''),
      garage: String(form.get('garage') ?? ''),
      started_on: String(form.get('started_on') ?? ''),
      work_done: String(form.get('work_done') ?? ''),
      parts: String(form.get('parts') ?? ''),
    });
    revalidatePath('/repairs');
    redirect(`/repairs/${created.repair.id}?done=opened`);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function closeRepairAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/repairs/${id}/close`, {
      ended_on: String(form.get('ended_on') ?? ''),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/repairs');
  revalidatePath(`/repairs/${id}`);
  redirect(`/repairs/${id}?done=closed`);
}

export async function cancelRepairAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/repairs/${id}/cancel`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/repairs');
  revalidatePath(`/repairs/${id}`);
  redirect(`/repairs/${id}?done=cancelled`);
}

export async function createGarageBillAction(
  repairId: string,
  vehicleId: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const uploaded = await uploadFileAction(form);
  if (typeof uploaded === 'string') return uploaded;
  const amount = costCentsFromRupees(String(form.get('amount') ?? ''));
  if (amount === null || amount < 1) return 'Enter the amount in LKR.';

  try {
    const api = await staffApi();
    await api<{ invoice: Invoice }>('POST', '/invoices', {
      supplier: String(form.get('supplier') ?? ''),
      number: String(form.get('number') ?? ''),
      date: String(form.get('date') ?? ''),
      total: amount,
      file: uploaded.id,
      repair: repairId,
      lines: [
        {
          vehicle: vehicleId,
          category: String(form.get('category') ?? ''),
          description: String(form.get('description') ?? ''),
          amount,
        },
      ],
      reason: String(form.get('reason') ?? '').trim() || null,
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }

  revalidatePath('/repairs');
  revalidatePath(`/repairs/${repairId}`);
  revalidatePath('/invoices');
  revalidatePath('/expenses');
  redirect(`/repairs/${repairId}?done=bill`);
}
