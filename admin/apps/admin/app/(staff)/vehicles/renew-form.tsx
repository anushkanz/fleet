'use client';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { renewDocumentAction } from '@/app/actions/documents';

export function RenewForm({ vehicleId, documentId }: { vehicleId: string; documentId: string }) {
  const action = renewDocumentAction.bind(null, vehicleId, documentId);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      <h3 className="font-medium">Renew</h3>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Renewal number" name="number" required />
      <Field label="Renewal start date" name="starts_on" type="date" required />
      <Field label="Renewal expiry date" name="expires_on" type="date" required />
      <FileUpload
        label="Renewal file"
        name="file"
        required
        hint="PDF, JPG, PNG or HEIC, up to 20 MB."
      />
      <Button type="submit" busy={pending}>
        Renew document
      </Button>
    </form>
  );
}
