'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { cancelTripAction } from '@/app/actions/trips';

export function CancelTripForm({ id }: { id: string }) {
  const action = cancelTripAction.bind(null, id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md min-w-0 gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Reason" name="reason" required hint="Kept in the change history." />
      <Button type="submit" look="danger" busy={pending}>
        Cancel trip
      </Button>
    </form>
  );
}
