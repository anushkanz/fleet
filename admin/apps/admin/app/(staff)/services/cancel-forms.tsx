'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import {
  cancelServicePlanAction,
  cancelServiceRecordAction,
  cancelServiceTypePlanAction,
} from '@/app/actions/services';

export function CancelTypePlanForm({ id }: { id: string }) {
  const t = useT();
  const cancel = cancelServiceTypePlanAction.bind(null, id);
  const [error, formAction, pending] = useActionState(cancel, null);

  return (
    <form action={formAction} className="grid max-w-md gap-2">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required />
      <Button type="submit" look="secondary" busy={pending}>
        {t('Cancel default plan')}
      </Button>
    </form>
  );
}

export function CancelPlanForm({ id }: { id: string }) {
  const t = useT();
  const cancel = cancelServicePlanAction.bind(null, id);
  const [error, formAction, pending] = useActionState(cancel, null);

  return (
    <form action={formAction} className="grid max-w-md gap-2">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required />
      <Button type="submit" look="secondary" busy={pending}>
        {t('Cancel vehicle plan')}
      </Button>
    </form>
  );
}

export function CancelRecordForm({ id }: { id: string }) {
  const t = useT();
  const cancel = cancelServiceRecordAction.bind(null, id);
  const [error, formAction, pending] = useActionState(cancel, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Cancel service record')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Reason')} name="reason" required />
      <Button type="submit" look="secondary" busy={pending}>
        {t('Cancel service record')}
      </Button>
    </form>
  );
}
