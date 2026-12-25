'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { cancelVehicleAction } from '@/app/actions/vehicles';

export function CancelVehicleForm({ id }: { id: string }) {
  const t = useT();
  const action = cancelVehicleAction.bind(null, id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required hint={t('Kept in the change history.')} />
      <Button type="submit" look="danger" busy={pending}>
        {t('Cancel vehicle')}
      </Button>
    </form>
  );
}
