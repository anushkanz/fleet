'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createExpenseAction } from '@/app/actions/expenses';
import type { ListItem } from '@/lib/lists';
import type { Vehicle } from '@/lib/vehicles';

export function ExpenseForm({
  vehicles,
  categories,
  suppliers,
  today,
}: {
  vehicles: Vehicle[];
  categories: ListItem[];
  suppliers: ListItem[];
  today: string;
}) {
  const t = useT();
  const [error, formAction, pending] = useActionState(createExpenseAction, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Enter an expense')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Date')} name="date" type="date" required defaultValue={today} />
      <label htmlFor="expense-vehicle" className="font-medium">
        {t('Vehicle')}
      </label>
      <select
        id="expense-vehicle"
        name="vehicle"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a vehicle')}</option>
        {vehicles
          .filter((entry) => !entry.cancelled)
          .map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.registration_number}
            </option>
          ))}
      </select>
      <label htmlFor="expense-category" className="font-medium">
        {t('Category')}
      </label>
      <select
        id="expense-category"
        name="category"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a category')}</option>
        {categories
          .filter((entry) => entry.active)
          .map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.name}
            </option>
          ))}
      </select>
      <Field label={t('Description')} name="description" required />
      <Field label={t('Amount LKR')} name="amount" required />
      <label htmlFor="expense-supplier" className="font-medium">
        {t('Supplier')}
      </label>
      <select
        id="expense-supplier"
        name="supplier"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a supplier')}</option>
        {suppliers
          .filter((entry) => entry.active)
          .map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.name}
            </option>
          ))}
      </select>
      <Field
        label={t('Reason')}
        name="reason"
        hint={t('Needed when the month is closed. Kept in the change history.')}
      />
      <Button type="submit" disabled={pending}>
        {t('Save expense')}
      </Button>
    </form>
  );
}
