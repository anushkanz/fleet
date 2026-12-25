'use client';

import { useT } from '@/app/i18n-provider';
import { Button, Notice } from '@fleet/ui';
import { useState } from 'react';
import { reviewExpenseAction } from '@/app/actions/expenses';

export function ReviewExpenseForm({ id, second }: { id: string; second: boolean }) {
  const t = useT();
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  return (
    <form
      className="grid max-w-md gap-4"
      action={async () => {
        setPending(true);
        const result = await reviewExpenseAction(id);
        setPending(false);
        if (result) setError(result);
      }}
    >
      {error && <Notice look="danger">{error}</Notice>}
      <Button type="submit" busy={pending}>
        {second ? t('Second review') : t('Review')}
      </Button>
    </form>
  );
}
