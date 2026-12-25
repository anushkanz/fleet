'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createGarageBillAction } from '@/app/actions/repairs';
import type { ListItem } from '@/lib/lists';

export function GarageBillForm({
  repairId,
  vehicleId,
  categories,
  suppliers,
  today,
}: {
  repairId: string;
  vehicleId: string;
  categories: ListItem[];
  suppliers: ListItem[];
  today: string;
}) {
  const t = useT();
  const save = createGarageBillAction.bind(null, repairId, vehicleId);
  const [error, formAction, pending] = useActionState(save, null);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('Garage bill')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="bill-supplier" className="font-medium">
        {t('Supplier')}
      </label>
      <select
        id="bill-supplier"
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
      <Field label={t('Invoice number')} name="number" required />
      <Field label={t('Invoice date')} name="date" type="date" defaultValue={today} required />
      <label htmlFor="bill-category" className="font-medium">
        {t('Category')}
      </label>
      <select
        id="bill-category"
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
      <FileUpload label={t('Invoice file')} name="file" accept="application/pdf,image/*" required />
      <Field
        label={t('Reason')}
        name="reason"
        hint={t('Needed when the month is closed. Kept in the change history.')}
      />
      <Button type="submit" busy={pending}>
        {t('Save garage bill')}
      </Button>
    </form>
  );
}
