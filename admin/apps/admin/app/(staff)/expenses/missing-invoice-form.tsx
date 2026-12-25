'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { attachInvoiceAction } from '@/app/actions/expenses';
import type { Expense } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';

export function MissingInvoiceForm({ expenses, today }: { expenses: Expense[]; today: string }) {
  const t = useT();
  const [error, formAction, pending] = useActionState(attachInvoiceAction, null);

  if (expenses.length === 0) {
    return <p className="text-muted">{t('No expenses are missing an invoice.')}</p>;
  }

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Add a missing invoice')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <fieldset className="grid gap-2">
        <legend className="font-medium">{t('Expenses')}</legend>
        {expenses.map((expense) => (
          <label key={expense.id} className="flex min-h-11 items-center gap-2">
            <input type="checkbox" name="expense" value={expense.id} />
            {expense.date} · {expense.vehicle.registration_number} · {expense.supplier.name} ·{' '}
            {expense.description} · {formatCostLkr(expense.amount)}
          </label>
        ))}
      </fieldset>
      <Field label={t('Invoice number')} name="number" required />
      <Field label={t('Invoice date')} name="date" type="date" required defaultValue={today} />
      <FileUpload label={t('Invoice file')} name="file" required />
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
