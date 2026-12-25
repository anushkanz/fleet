'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { twoStepAction } from '../actions/auth';

export function TwoStepForm() {
  const t = useT();
  const [error, action, pending] = useActionState(twoStepAction, null);

  return (
    <form action={action} className="grid gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field
        label={t('Two-step code')}
        name="code"
        inputMode="numeric"
        autoComplete="one-time-code"
        required
      />
      <Button type="submit" busy={pending}>
        {t('Continue')}
      </Button>
    </form>
  );
}
