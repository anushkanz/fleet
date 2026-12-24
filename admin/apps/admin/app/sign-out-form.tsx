'use client';

import { signOutAction } from './actions/auth';
import { browserDraftStorage, clearPaperBookDrafts } from '@/lib/paper-book-draft';

export function SignOutForm({ userId }: { userId: number }) {
  return (
    <form
      action={signOutAction}
      className="mt-4"
      onSubmit={() => {
        clearPaperBookDrafts(browserDraftStorage(), userId);
      }}
    >
      <button type="submit" className="text-sm text-accent underline">
        Sign out
      </button>
    </form>
  );
}
