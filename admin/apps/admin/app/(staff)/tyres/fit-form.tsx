'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createVehiclePartAction } from '@/app/actions/parts';
import type { Vehicle } from '@/lib/vehicles';

export function FitForm({ vehicles, today }: { vehicles: Vehicle[]; today: string }) {
  const t = useT();
  const [error, formAction, pending] = useActionState(createVehiclePartAction, null);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('Fit a tyre or battery')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="part-vehicle" className="font-medium">
        {t('Vehicle')}
      </label>
      <select
        id="part-vehicle"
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
      <label htmlFor="part-kind" className="font-medium">
        {t('Kind')}
      </label>
      <select
        id="part-kind"
        name="kind"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue="tyre"
      >
        <option value="tyre">{t('Tyre')}</option>
        <option value="battery">{t('Battery')}</option>
      </select>
      <Field label={t('Fitted date')} name="fitted_on" type="date" defaultValue={today} required />
      <Field label={t('Fitted mileage')} name="fitted_mileage" type="number" min={0} required />
      <Field label={t('Position')} name="position" required />
      <Field label={t('Life km')} name="life_km" type="number" min={1} required />
      <Field label={t('Life months')} name="life_months" type="number" min={1} required />
      <Button type="submit" busy={pending}>
        {t('Save tyre or battery')}
      </Button>
    </form>
  );
}
