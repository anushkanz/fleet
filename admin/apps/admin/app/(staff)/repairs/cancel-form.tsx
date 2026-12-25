'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { cancelRepairAction } from '@/app/actions/repairs';

export function CancelRepairForm({ id }: { id: string }) {
  const cancel = cancelRepairAction.bind(null, id);
  const [error, formAction, pending] = useActionState(cancel, null);

  return (
    <form action={formAction} className="grid max-w-md gap-3">
      <h2 className="text-lg font-medium">Cancel repair</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Reason" name="reason" required />
      <Button type="submit" look="secondary" busy={pending}>
        Cancel repair
      </Button>
    </form>
  );
}
