'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { replaceVehiclePartAction } from '@/app/actions/parts';

export function ReplaceForm({
  id,
  today,
  position,
}: {
  id: string;
  today: string;
  position: string;
}) {
  const t = useT();
  const replace = replaceVehiclePartAction.bind(null, id);
  const [error, formAction, pending] = useActionState(replace, null);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('Replace tyre or battery')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Fitted date')} name="fitted_on" type="date" defaultValue={today} required />
      <Field label={t('Fitted mileage')} name="fitted_mileage" type="number" min={0} required />
      <Field label={t('Position')} name="position" defaultValue={position} required />
      <Field label={t('Life km')} name="life_km" type="number" min={1} required />
      <Field label={t('Life months')} name="life_months" type="number" min={1} required />
      <Button type="submit" busy={pending}>
        {t('Save replacement')}
      </Button>
    </form>
  );
}
