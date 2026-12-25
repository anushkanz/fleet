'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { deactivateUserAction } from '@/app/actions/users';

export function DeactivateUserForm({ id }: { id: string }) {
  const t = useT();
  const action = deactivateUserAction.bind(null, id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" hint={t('Optional. Kept in the change history.')} />
      <Button type="submit" look="danger" busy={pending}>
        {t('Deactivate')}
      </Button>
    </form>
  );
}
