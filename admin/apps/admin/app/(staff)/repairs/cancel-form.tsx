'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { cancelRepairAction } from '@/app/actions/repairs';

export function CancelRepairForm({ id }: { id: string }) {
  const t = useT();
  const cancel = cancelRepairAction.bind(null, id);
  const [error, formAction, pending] = useActionState(cancel, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Cancel repair')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required />
      <Button type="submit" look="secondary" busy={pending}>
        {t('Cancel repair')}
      </Button>
    </form>
  );
}
