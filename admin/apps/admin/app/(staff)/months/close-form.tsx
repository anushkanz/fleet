'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { closeMonthAction } from '@/app/actions/months';

export function CloseMonthForm({ year, month }: { year: number; month: number }) {
  const t = useT();
  const [error, formAction, pending] = useActionState(closeMonthAction, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">{t('Close a month')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Year')} name="year" type="number" required defaultValue={String(year)} />
      <label htmlFor="month" className="font-medium">
        {t('Month')}
      </label>
      <select
        id="month"
        name="month"
        required
        defaultValue={String(month)}
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
      >
        {[
          'January',
          'February',
          'March',
          'April',
          'May',
          'June',
          'July',
          'August',
          'September',
          'October',
          'November',
          'December',
        ].map((label, index) => (
          <option key={t(label)} value={index + 1}>
            {t(label)}
          </option>
        ))}
      </select>
      <Button type="submit" busy={pending}>
        {t('Close month')}
      </Button>
    </form>
  );
}
