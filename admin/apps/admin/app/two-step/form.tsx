'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { twoStepAction } from '../actions/auth';

export function TwoStepForm() {
  const [error, action, pending] = useActionState(twoStepAction, null);

  return (
    <form action={action} className="grid gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field
        label="Two-step code"
        name="code"
        inputMode="numeric"
        autoComplete="one-time-code"
        required
      />
      <Button type="submit" busy={pending}>
        Continue
      </Button>
    </form>
  );
}
