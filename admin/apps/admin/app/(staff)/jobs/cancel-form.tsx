'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { cancelJobAction } from '@/app/actions/jobs';

export function CancelJobForm({ id }: { id: string }) {
  const t = useT();
  const action = cancelJobAction.bind(null, id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md min-w-0 gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required hint={t('Kept in the change history.')} />
      <Button type="submit" look="danger" busy={pending}>
        {t('Cancel job')}
      </Button>
    </form>
  );
}
