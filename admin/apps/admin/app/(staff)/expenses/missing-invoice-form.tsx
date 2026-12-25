'use client';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { attachInvoiceAction } from '@/app/actions/expenses';
import type { Expense } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';

export function MissingInvoiceForm({ expenses, today }: { expenses: Expense[]; today: string }) {
  const [error, formAction, pending] = useActionState(attachInvoiceAction, null);

  if (expenses.length === 0) {
    return <p className="text-muted">No expenses are missing an invoice.</p>;
  }

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">Add a missing invoice</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <fieldset className="grid gap-2">
        <legend className="font-medium">Expenses</legend>
        {expenses.map((expense) => (
          <label key={expense.id} className="flex min-h-11 items-center gap-2">
            <input type="checkbox" name="expense" value={expense.id} />
            {expense.date} · {expense.vehicle.registration_number} · {expense.supplier.name} ·{' '}
            {expense.description} · {formatCostLkr(expense.amount)}
          </label>
        ))}
      </fieldset>
      <Field label="Invoice number" name="number" required />
      <Field label="Invoice date" name="date" type="date" required defaultValue={today} />
      <FileUpload label="Invoice file" name="file" required />
      <Field
        label="Reason"
        name="reason"
        hint="Needed when the month is closed. Kept in the change history."
      />
      <Button type="submit" disabled={pending}>
        Save invoice
      </Button>
    </form>
  );
}
