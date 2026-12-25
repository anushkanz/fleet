'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createListItemAction } from '@/app/actions/lists';

export function AddListItemForm({ list }: { list: string }) {
  const t = useT();
  const action = createListItemAction.bind(null, list);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="flex flex-wrap items-end gap-3">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Name')} name="name" required />
      <Button type="submit" busy={pending}>
        {t('Add')}
      </Button>
    </form>
  );
}
