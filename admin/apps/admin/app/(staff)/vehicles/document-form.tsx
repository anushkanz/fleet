'use client';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createDocumentAction } from '@/app/actions/documents';
import { vehicleDocumentTypes } from '@/lib/documents';

export function DocumentForm({ vehicleId, usedTypes }: { vehicleId: string; usedTypes: string[] }) {
  const action = createDocumentAction.bind(null, vehicleId);
  const [error, formAction, pending] = useActionState(action, null);
  const available = vehicleDocumentTypes.filter((item) => !usedTypes.includes(item.value));

  if (available.length === 0) {
    return null;
  }

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      <h2 className="text-lg font-medium">Add a document</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <div className="grid gap-1">
        <label htmlFor="type" className="font-medium">
          Document type
        </label>
        <select
          id="type"
          name="type"
          required
          className="min-h-11 rounded-control border border-line bg-surface px-3"
        >
          {available.map((item) => (
            <option key={item.value} value={item.value}>
              {item.label}
            </option>
          ))}
        </select>
      </div>
      <Field label="Number" name="number" required />
      <Field label="Start date" name="starts_on" type="date" required />
      <Field label="Expiry date" name="expires_on" type="date" required />
      <FileUpload label="File" name="file" required hint="PDF, JPG, PNG or HEIC, up to 20 MB." />
      <Button type="submit" busy={pending}>
        Add document
      </Button>
    </form>
  );
}
