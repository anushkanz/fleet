'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { cancelVehiclePartAction } from '@/app/actions/parts';

export function CancelPartForm({ id }: { id: string }) {
  const t = useT();
  const cancel = cancelVehiclePartAction.bind(null, id);
  const [error, formAction, pending] = useActionState(cancel, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Cancel tyre or battery')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required />
      <Button type="submit" look="secondary" busy={pending}>
        {t('Cancel tyre or battery')}
      </Button>
    </form>
  );
}
