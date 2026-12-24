'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { undoImportAction } from '@/app/actions/imports';

export function UndoImportForm({ id }: { id: string }) {
  const action = undoImportAction.bind(null, id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Undo reason" name="reason" required />
      <Button type="submit" busy={pending}>
        Undo import
      </Button>
    </form>
  );
}
