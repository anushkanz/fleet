'use client';

import { useT } from '@/app/i18n-provider';

import { Button } from '@fleet/ui';
import { useState } from 'react';
import { fileLinkAction } from '@/app/actions/files';

export function OpenFileButton({ fileId }: { fileId: string }) {
  const t = useT();
  const [error, setError] = useState<string | null>(null);

  return (
    <div className="grid gap-1">
      <Button
        type="button"
        look="secondary"
        onClick={async () => {
          const link = await fileLinkAction(fileId);
          if (typeof link === 'string') {
            setError(link);
            return;
          }
          window.open(link.url, '_blank', 'noopener,noreferrer');
        }}
      >
        {t('Open file')}
      </Button>
      {error && <p className="text-sm text-danger">{error}</p>}
    </div>
  );
}
