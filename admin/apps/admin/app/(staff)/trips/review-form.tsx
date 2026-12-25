'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Notice } from '@fleet/ui';
import { useState } from 'react';
import { reviewTripAction } from '@/app/actions/trips';

export function ReviewTripForm({ id }: { id: string }) {
  const t = useT();
  const [error, setError] = useState<string | null>(null);
  const [pending, setPending] = useState(false);

  return (
    <form
      className="grid max-w-md gap-4"
      action={async () => {
        setPending(true);
        const result = await reviewTripAction(id);
        setPending(false);
        if (result) setError(result);
      }}
    >
      {error && <Notice look="danger">{error}</Notice>}
      <Button type="submit" busy={pending}>
        {t('Review')}
      </Button>
    </form>
  );
}
