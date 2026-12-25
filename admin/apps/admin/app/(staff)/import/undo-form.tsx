'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { undoImportAction } from '@/app/actions/imports';

export function UndoImportForm({ id }: { id: string }) {
  const t = useT();
  const action = undoImportAction.bind(null, id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Undo reason')} name="reason" required />
      <Button type="submit" busy={pending}>
        {t('Undo import')}
      </Button>
    </form>
  );
}
