'use client';

import { useT } from '@/app/i18n-provider';

import { signOutAction } from './actions/auth';
import { browserDraftStorage, clearPaperBookDrafts } from '@/lib/paper-book-draft';

export function SignOutForm({ userId }: { userId: number }) {
  const t = useT();
  return (
    <form
      action={signOutAction}
      className="mt-4"
      onSubmit={() => {
        clearPaperBookDrafts(browserDraftStorage(), userId);
      }}
    >
      <button type="submit" className="text-sm text-accent underline">
        {t('Sign out')}
      </button>
    </form>
  );
}
