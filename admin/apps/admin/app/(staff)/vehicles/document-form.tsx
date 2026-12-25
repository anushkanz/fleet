'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createDocumentAction } from '@/app/actions/documents';
import { vehicleDocumentTypes } from '@/lib/documents';

export function DocumentForm({ vehicleId, usedTypes }: { vehicleId: string; usedTypes: string[] }) {
  const t = useT();
  const action = createDocumentAction.bind(null, vehicleId);
  const [error, formAction, pending] = useActionState(action, null);
  const available = vehicleDocumentTypes.filter((item) => !usedTypes.includes(item.value));

  if (available.length === 0) {
    return null;
  }

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      <h2 className="text-lg font-medium">{t('Add a document')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <div className="grid gap-1">
        <label htmlFor="type" className="font-medium">
          {t('Document type')}
        </label>
        <select
          id="type"
          name="type"
          required
          className="min-h-11 rounded-control border border-line bg-surface px-3"
        >
          {available.map((item) => (
            <option key={item.value} value={item.value}>
              {t(item.label)}
            </option>
          ))}
        </select>
      </div>
      <Field label={t('Number')} name="number" required />
      <Field label={t('Start date')} name="starts_on" type="date" required />
      <Field label={t('Expiry date')} name="expires_on" type="date" required />
      <FileUpload
        label={t('File')}
        name="file"
        required
        hint={t('PDF, JPG, PNG or HEIC, up to 20 MB.')}
      />
      <Button type="submit" busy={pending}>
        {t('Add document')}
      </Button>
    </form>
  );
}
