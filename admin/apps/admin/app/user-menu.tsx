'use client';

import { useT } from '@/app/i18n-provider';
import Link from 'next/link';
import { useEffect, useId, useRef, useState } from 'react';
import { SignOutForm } from './sign-out-form';
import { userInitials } from '@/lib/user-menu';

export function UserMenu({ userId, name, email }: { userId: number; name: string; email: string }) {
  const t = useT();
  const [open, setOpen] = useState(false);
  const rootRef = useRef<HTMLDivElement>(null);
  const menuId = useId();

  useEffect(() => {
    if (!open) return;

    function onPointerDown(event: MouseEvent) {
      if (rootRef.current && !rootRef.current.contains(event.target as Node)) {
        setOpen(false);
      }
    }

    function onKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') setOpen(false);
    }

    document.addEventListener('mousedown', onPointerDown);
    document.addEventListener('keydown', onKeyDown);
    return () => {
      document.removeEventListener('mousedown', onPointerDown);
      document.removeEventListener('keydown', onKeyDown);
    };
  }, [open]);

  return (
    <div className="relative" ref={rootRef}>
      <button
        type="button"
        className="flex size-9 items-center justify-center rounded-full border border-line bg-surface text-sm font-medium hover:bg-canvas"
        aria-expanded={open}
        aria-haspopup="menu"
        aria-controls={menuId}
        aria-label={t('Account menu')}
        onClick={() => setOpen((current) => !current)}
      >
        <span aria-hidden="true">{userInitials(name)}</span>
      </button>
      {open ? (
        <div
          id={menuId}
          role="menu"
          aria-label={t('Account')}
          className="absolute right-0 z-50 mt-2 w-56 rounded-control border border-line bg-surface py-1 shadow-md"
        >
          <div className="border-b border-line px-3 py-2">
            <p className="truncate text-sm font-medium">{name}</p>
            <p className="truncate text-xs text-muted">{email}</p>
          </div>
          <Link
            role="menuitem"
            href="/account"
            className="block px-3 py-2 text-sm hover:bg-canvas"
            onClick={() => setOpen(false)}
          >
            {t('Account settings')}
          </Link>
          <SignOutForm userId={userId} look="menuitem" onSignOut={() => setOpen(false)} />
        </div>
      ) : null}
    </div>
  );
}
