'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { renewDocumentAction } from '@/app/actions/documents';

export function RenewForm({ vehicleId, documentId }: { vehicleId: string; documentId: string }) {
  const t = useT();
  const action = renewDocumentAction.bind(null, vehicleId, documentId);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      <h3 className="font-medium">{t('Renew')}</h3>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Renewal number')} name="number" required />
      <Field label={t('Renewal start date')} name="starts_on" type="date" required />
      <Field label={t('Renewal expiry date')} name="expires_on" type="date" required />
      <FileUpload
        label={t('Renewal file')}
        name="file"
        required
        hint={t('PDF, JPG, PNG or HEIC, up to 20 MB.')}
      />
      <Button type="submit" busy={pending}>
        {t('Renew document')}
      </Button>
    </form>
  );
}
