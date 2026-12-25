'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createServiceRecordAction } from '@/app/actions/services';
import type { ServicePlan } from '@/lib/services';

export function RecordForm({ plans, today }: { plans: ServicePlan[]; today: string }) {
  const t = useT();
  const [error, formAction, pending] = useActionState(createServiceRecordAction, null);
  const openPlans = plans.filter((plan) => !plan.cancelled);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('New service record')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      {openPlans.length === 0 ? (
        <Notice look="warning">{t('Set a service plan before recording a service.')}</Notice>
      ) : (
        <>
          <label htmlFor="record-plan" className="font-medium">
            {t('Service plan')}
          </label>
          <select
            id="record-plan"
            name="plan"
            required
            className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
            defaultValue=""
          >
            <option value="">{t('Choose a service plan')}</option>
            {openPlans.map((plan) => (
              <option key={plan.id} value={plan.id}>
                {plan.vehicle.registration_number} · {plan.name}
              </option>
            ))}
          </select>
          <Field
            label={t('Service date')}
            name="serviced_on"
            type="date"
            defaultValue={today}
            required
          />
          <Field label={t('Service mileage')} name="mileage" type="number" min={0} required />
          <Field label={t('Work done')} name="work_done" required />
          <Button type="submit" busy={pending}>
            {t('Save service record')}
          </Button>
        </>
      )}
    </form>
  );
}
