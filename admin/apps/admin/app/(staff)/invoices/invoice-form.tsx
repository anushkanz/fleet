'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState, useState } from 'react';
import { createInvoiceAction } from '@/app/actions/expenses';
import type { ListItem } from '@/lib/lists';
import type { Vehicle } from '@/lib/vehicles';

export function InvoiceForm({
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
  const [error, formAction, pending] = useActionState(createInvoiceAction, null);
  const [lines, setLines] = useState([0]);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('Enter an invoice')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="invoice-supplier" className="font-medium">
        {t('Supplier')}
      </label>
      <select
        id="invoice-supplier"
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
      <Field label={t('Invoice date')} name="date" type="date" required defaultValue={today} />
      <FileUpload label={t('Invoice file')} name="file" required />
      {lines.map((line) => (
        <fieldset key={line} className="grid gap-2 rounded-control border border-line p-3">
          <legend className="font-medium">
            {t('Line')} {line + 1}
          </legend>
          <label htmlFor={`line-vehicle-${line}`} className="font-medium">
            {t('Vehicle line')} {line + 1}
          </label>
          <select
            id={`line-vehicle-${line}`}
            name="line_vehicle"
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
          <label htmlFor={`line-category-${line}`} className="font-medium">
            {t('Category line')} {line + 1}
          </label>
          <select
            id={`line-category-${line}`}
            name="line_category"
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
          <Field label={`${t('Description line')} ${line + 1}`} name="line_description" required />
          <Field label={`${t('Amount LKR line')} ${line + 1}`} name="line_amount" required />
        </fieldset>
      ))}
      <Button
        type="button"
        look="secondary"
        onClick={() => setLines((current) => [...current, current.length])}
      >
        {t('Add line')}
      </Button>
      <Field
        label={t('Reason')}
        name="reason"
        hint={t('Needed when the month is closed. Kept in the change history.')}
      />
      <Button type="submit" disabled={pending}>
        {t('Save invoice')}
      </Button>
    </form>
  );
}
