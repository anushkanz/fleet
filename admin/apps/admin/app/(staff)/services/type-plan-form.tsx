'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createServiceTypePlanAction } from '@/app/actions/services';
import type { ListItem } from '@/lib/lists';

export function TypePlanForm({ types }: { types: ListItem[] }) {
  const t = useT();
  const [error, formAction, pending] = useActionState(createServiceTypePlanAction, null);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('Default plan by vehicle type')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="type-plan-type" className="font-medium">
        {t('Vehicle type')}
      </label>
      <select
        id="type-plan-type"
        name="vehicle_type"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a vehicle type')}</option>
        {types
          .filter((type) => type.active)
          .map((type) => (
            <option key={type.id} value={type.id}>
              {type.name}
            </option>
          ))}
      </select>
      <Field label={t('Plan name')} name="name" required />
      <Field label={t('Interval km')} name="interval_km" type="number" min={1} required />
      <Field label={t('Interval months')} name="interval_months" type="number" min={1} required />
      <Button type="submit" busy={pending}>
        {t('Save default plan')}
      </Button>
    </form>
  );
}
