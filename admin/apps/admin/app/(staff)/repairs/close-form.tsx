'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { closeRepairAction } from '@/app/actions/repairs';

export function CloseRepairForm({ id, today }: { id: string; today: string }) {
  const t = useT();
  const close = closeRepairAction.bind(null, id);
  const [error, formAction, pending] = useActionState(close, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Close repair')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('End date')} name="ended_on" type="date" defaultValue={today} required />
      <Button type="submit" busy={pending}>
        {t('Close repair')}
      </Button>
    </form>
  );
}
