'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { uploadFileAction } from '@/app/actions/files';
import { staffApi } from '@/lib/api';
import type { VehicleDocument } from '@/lib/documents';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function createDocumentAction(
  vehicleId: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const uploaded = await uploadFileAction(form);
  if (typeof uploaded === 'string') return uploaded;

  try {
    const api = await staffApi();
    await api<{ document: VehicleDocument }>('POST', `/vehicles/${vehicleId}/documents`, {
      type: String(form.get('type') ?? ''),
      number: String(form.get('number') ?? ''),
      starts_on: String(form.get('starts_on') ?? ''),
      expires_on: String(form.get('expires_on') ?? ''),
      file: uploaded.id,
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath(`/vehicles/${vehicleId}`);
  redirect(`/vehicles/${vehicleId}?tab=documents&done=document`);
}

export async function renewDocumentAction(
  vehicleId: string,
  documentId: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const uploaded = await uploadFileAction(form);
  if (typeof uploaded === 'string') return uploaded;

  try {
    const api = await staffApi();
    await api<{ document: VehicleDocument }>(
      'POST',
      `/vehicles/${vehicleId}/documents/${documentId}/renew`,
      {
        number: String(form.get('number') ?? ''),
        starts_on: String(form.get('starts_on') ?? ''),
        expires_on: String(form.get('expires_on') ?? ''),
        file: uploaded.id,
      },
    );
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath(`/vehicles/${vehicleId}`);
  redirect(`/vehicles/${vehicleId}?tab=documents&done=renewed`);
}
