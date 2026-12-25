'use client';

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
  const save = createGarageBillAction.bind(null, repairId, vehicleId);
  const [error, formAction, pending] = useActionState(save, null);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">Garage bill</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="bill-supplier" className="font-medium">
        Supplier
      </label>
      <select
        id="bill-supplier"
        name="supplier"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">Choose a supplier</option>
        {suppliers
          .filter((entry) => entry.active)
          .map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.name}
            </option>
          ))}
      </select>
      <Field label="Invoice number" name="number" required />
      <Field label="Invoice date" name="date" type="date" defaultValue={today} required />
      <label htmlFor="bill-category" className="font-medium">
        Category
      </label>
      <select
        id="bill-category"
        name="category"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">Choose a category</option>
        {categories
          .filter((entry) => entry.active)
          .map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.name}
            </option>
          ))}
      </select>
      <Field label="Description" name="description" required />
      <Field label="Amount LKR" name="amount" required />
      <FileUpload label="Invoice file" name="file" accept="application/pdf,image/*" required />
      <Field
        label="Reason"
        name="reason"
        hint="Needed when the month is closed. Kept in the change history."
      />
      <Button type="submit" busy={pending}>
        Save garage bill
      </Button>
    </form>
  );
}
