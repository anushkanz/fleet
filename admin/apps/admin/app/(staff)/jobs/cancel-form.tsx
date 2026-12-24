'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { cancelJobAction } from '@/app/actions/jobs';

export function CancelJobForm({ id }: { id: string }) {
  const action = cancelJobAction.bind(null, id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md min-w-0 gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Reason" name="reason" required hint="Kept in the change history." />
      <Button type="submit" look="danger" busy={pending}>
        Cancel job
      </Button>
    </form>
  );
}
