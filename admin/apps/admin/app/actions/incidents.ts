'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { uploadFileAction } from '@/app/actions/files';
import { staffApi } from '@/lib/api';
import { costCentsFromRupees } from '@/lib/fuel';
import type { Incident } from '@/lib/incidents';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

async function uploadedId(form: FormData, field: string): Promise<string | null | undefined> {
  const file = form.get(field);
  if (!(file instanceof File) || file.size === 0) return null;
  const payload = new FormData();
  payload.set('file', file);
  const uploaded = await uploadFileAction(payload);
  if (typeof uploaded === 'string') return undefined;
  return uploaded.id;
}

export async function createIncidentAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const fileId = await uploadedId(form, 'file');
  if (fileId === undefined) return 'Choose a file.';

  const hasFine = form.get('has_fine') === 'on';
  let photoId: string | null = null;
  if (hasFine) {
    const photo = await uploadedId(form, 'photo');
    if (photo === undefined || photo === null) return 'Choose a photo of the fine.';
    photoId = photo;
  }

  const amount = hasFine ? costCentsFromRupees(String(form.get('amount') ?? '')) : null;
  if (hasFine && (amount === null || amount < 1)) return 'Enter the fine amount in LKR.';

  try {
    const api = await staffApi();
    const created = await api<{ incident: Incident }>('POST', '/incidents', {
      date: String(form.get('date') ?? ''),
      vehicle: String(form.get('vehicle') ?? ''),
      driver: String(form.get('driver') ?? ''),
      place: String(form.get('place') ?? ''),
      description: String(form.get('description') ?? ''),
      police_station: String(form.get('police_station') ?? ''),
      files: fileId ? [fileId] : [],
      claim: form.get('has_claim') === 'on',
      fine: hasFine
        ? {
            amount,
            issued_by: String(form.get('issued_by') ?? ''),
            photo: photoId,
            supplier: String(form.get('supplier') ?? '') || null,
            supplier_name: String(form.get('supplier_name') ?? '').trim() || null,
          }
        : null,
      reason: String(form.get('reason') ?? '').trim() || null,
    });
    revalidatePath('/incidents');
    redirect(`/incidents/${created.incident.id}?done=created`);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

async function incidentAction(
  id: string,
  path: string,
  body: Record<string, unknown>,
  done: string,
) {
  try {
    const api = await staffApi();
    await api('POST', `/incidents/${id}/${path}`, body);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/incidents');
  revalidatePath(`/incidents/${id}`);
  redirect(`/incidents/${id}?done=${done}`);
}

export async function payFineAction(id: string, _prev: string | null, form: FormData) {
  return incidentAction(
    id,
    'fine/pay',
    { reason: String(form.get('reason') ?? '').trim() || null },
    'paid',
  );
}

export async function courtFineAction(id: string, _prev: string | null, form: FormData) {
  return incidentAction(
    id,
    'fine/court',
    { reason: String(form.get('reason') ?? '').trim() || null },
    'court',
  );
}

export async function closeFineAction(id: string, _prev: string | null, form: FormData) {
  return incidentAction(
    id,
    'fine/close',
    {
      details: String(form.get('details') ?? '').trim(),
      reason: String(form.get('reason') ?? '').trim() || null,
    },
    'closed',
  );
}

export async function claimClaimedAction(id: string, _prev: string | null, form: FormData) {
  return incidentAction(
    id,
    'claim/claimed',
    { reason: String(form.get('reason') ?? '').trim() || null },
    'claimed',
  );
}

export async function claimPaidAction(id: string, _prev: string | null, form: FormData) {
  return incidentAction(
    id,
    'claim/paid',
    { reason: String(form.get('reason') ?? '').trim() || null },
    'got-paid',
  );
}

export async function claimRefusedAction(id: string, _prev: string | null, form: FormData) {
  return incidentAction(
    id,
    'claim/refuse',
    { reason: String(form.get('reason') ?? '').trim() || null },
    'refused',
  );
}

export async function cancelIncidentAction(id: string, _prev: string | null, form: FormData) {
  return incidentAction(
    id,
    'cancel',
    { reason: String(form.get('reason') ?? '').trim() },
    'cancelled',
  );
}
