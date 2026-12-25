'use client';

import { useT } from '@/app/i18n-provider';

import { signOutAction } from './actions/auth';
import { browserDraftStorage, clearPaperBookDrafts } from '@/lib/paper-book-draft';

export function SignOutForm({
  userId,
  look = 'link',
  onSignOut,
}: {
  userId: number;
  look?: 'link' | 'menuitem';
  onSignOut?: () => void;
}) {
  const t = useT();
  return (
    <form
      action={signOutAction}
      className={look === 'menuitem' ? '' : 'mt-4'}
      onSubmit={() => {
        onSignOut?.();
        clearPaperBookDrafts(browserDraftStorage(), userId);
      }}
    >
      <button
        type="submit"
        role={look === 'menuitem' ? 'menuitem' : undefined}
        className={
          look === 'menuitem'
            ? 'block w-full px-3 py-2 text-left text-sm hover:bg-canvas'
            : 'text-sm text-accent underline'
        }
      >
        {t('Sign out')}
      </button>
    </form>
  );
}
