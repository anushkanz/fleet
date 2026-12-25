'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createServicePlanAction } from '@/app/actions/services';
import type { Vehicle } from '@/lib/vehicles';

export function PlanForm({ vehicles, today }: { vehicles: Vehicle[]; today: string }) {
  const t = useT();
  const [error, formAction, pending] = useActionState(createServicePlanAction, null);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('Plan on a vehicle')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="plan-vehicle" className="font-medium">
        {t('Vehicle')}
      </label>
      <select
        id="plan-vehicle"
        name="vehicle"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a vehicle')}</option>
        {vehicles
          .filter((vehicle) => !vehicle.cancelled)
          .map((vehicle) => (
            <option key={vehicle.id} value={vehicle.id}>
              {vehicle.registration_number}
            </option>
          ))}
      </select>
      <Field label={t('Plan name')} name="name" required />
      <Field label={t('Interval km')} name="interval_km" type="number" min={1} required />
      <Field label={t('Interval months')} name="interval_months" type="number" min={1} required />
      <Field
        label={t('Last service date')}
        name="last_serviced_on"
        type="date"
        defaultValue={today}
        required
      />
      <Field
        label={t('Last service mileage')}
        name="last_serviced_mileage"
        type="number"
        min={0}
        required
      />
      <Button type="submit" busy={pending}>
        {t('Save vehicle plan')}
      </Button>
    </form>
  );
}
