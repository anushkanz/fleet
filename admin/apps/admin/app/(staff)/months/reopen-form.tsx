'use client';

import { Button, Notice } from '@fleet/ui';
import { useState } from 'react';
import { reopenMonthAction } from '@/app/actions/months';

export function ReopenMonthForm({ id }: { id: string }) {
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  return (
    <form
      className="grid gap-2"
      action={async () => {
        setPending(true);
        const result = await reopenMonthAction(id);
        setPending(false);
        if (result) setError(result);
      }}
    >
      {error && <Notice look="danger">{error}</Notice>}
      <Button type="submit" look="secondary" busy={pending}>
        Reopen month
      </Button>
    </form>
  );
}
