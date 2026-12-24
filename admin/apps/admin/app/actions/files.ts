'use server';

import { ApiError } from '@fleet/api-client';
import { staffApi } from '@/lib/api';

export type StoredFile = {
  id: string;
  original_name: string;
  mime: string;
  size: number;
};

export type FileLink = {
  url: string;
  expires_at: string;
};

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function uploadFileAction(form: FormData): Promise<StoredFile | string> {
  const file = form.get('file');
  if (!(file instanceof File) || file.size === 0) return 'Choose a file.';

  const payload = new FormData();
  payload.set('file', file);

  try {
    const api = await staffApi();
    const { file: stored } = await api<{ file: StoredFile }>('POST', '/files', payload);
    return stored;
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function fileLinkAction(id: string): Promise<FileLink | string> {
  try {
    const api = await staffApi();
    const { link } = await api<{ link: FileLink }>('POST', `/files/${id}/link`);
    return link;
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}
