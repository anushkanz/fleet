'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { staffApi } from '@/lib/api';
import type { ImportKind, ImportPreview, SpreadsheetImport } from '@/lib/imports';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

function kindOf(form: FormData): ImportKind {
  const kind = String(form.get('kind') ?? '');
  if (kind === 'drivers' || kind === 'documents') return kind;
  return 'vehicles';
}

function spreadsheet(form: FormData): FormData | string {
  const file = form.get('file');
  if (!(file instanceof File) || file.size === 0) return 'Choose a spreadsheet.';
  const payload = new FormData();
  payload.set('file', file);
  return payload;
}

export async function previewImportAction(
  _prev: ImportPreview | string | null,
  form: FormData,
): Promise<ImportPreview | string> {
  const payload = spreadsheet(form);
  if (typeof payload === 'string') return payload;

  try {
    const api = await staffApi();
    return await api<ImportPreview>('POST', `/imports/${kindOf(form)}/preview`, payload);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function saveImportAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const payload = spreadsheet(form);
  if (typeof payload === 'string') return payload;

  try {
    const api = await staffApi();
    await api<{ import: SpreadsheetImport }>('POST', `/imports/${kindOf(form)}`, payload);
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/import');
  revalidatePath('/vehicles');
  return 'saved';
}

export async function undoImportAction(
  id: string,
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/imports/${id}/undo`, {
      reason: String(form.get('reason') ?? '').trim(),
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/import');
  revalidatePath('/vehicles');
  return null;
}

export async function uploadImportFilesAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const files = form
    .getAll('files')
    .filter((file): file is File => file instanceof File && file.size > 0);
  if (files.length === 0) return 'Choose the document files.';

  try {
    const api = await staffApi();
    for (const file of files) {
      const payload = new FormData();
      payload.set('file', file);
      await api('POST', '/files', payload);
    }
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
  revalidatePath('/import');
  return 'uploaded';
}
