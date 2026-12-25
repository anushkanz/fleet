'use client';

import { useT } from '@/app/i18n-provider';
import { useEffect, useState, type ReactNode } from 'react';
import { StaffNav } from './staff-nav';
import { UserMenu } from './user-menu';
import type { MenuGroup } from '@/lib/menu';

export function StaffFrame({
  user,
  groups,
  startCollapsed,
  children,
}: {
  user: { id: number; name: string; email: string };
  groups: MenuGroup[];
  startCollapsed: boolean;
  children: ReactNode;
}) {
  const t = useT();
  const [collapsed, setCollapsed] = useState(startCollapsed);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [desktop, setDesktop] = useState(true);

  useEffect(() => {
    const media = window.matchMedia('(min-width: 768px)');
    const update = () => setDesktop(media.matches);
    update();
    media.addEventListener('change', update);
    return () => media.removeEventListener('change', update);
  }, []);

  useEffect(() => {
    if (!mobileOpen) return;
    function onKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') setMobileOpen(false);
    }
    document.addEventListener('keydown', onKeyDown);
    return () => document.removeEventListener('keydown', onKeyDown);
  }, [mobileOpen]);

  return (
    <div className="flex min-h-dvh">
      {desktop ? (
        <aside
          className={`sticky top-0 hidden h-dvh shrink-0 border-r border-line bg-surface md:block ${
            collapsed ? 'w-16' : 'w-60'
          }`}
        >
          <StaffNav
            groups={groups}
            staffLabel={t('Staff')}
            collapsed={collapsed}
            onCollapsedChange={setCollapsed}
            showCollapse
          />
        </aside>
      ) : null}

      {!desktop && mobileOpen ? (
        <div className="fixed inset-0 z-40 md:hidden">
          <button
            type="button"
            className="absolute inset-0 bg-ink/40"
            aria-label={t('Close menu overlay')}
            onClick={() => setMobileOpen(false)}
          />
          <aside
            id="mobile-nav"
            className="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-surface shadow-lg"
          >
            <div className="flex items-center justify-between border-b border-line px-4 py-3">
              <p className="text-sm font-medium">{t('Menu')}</p>
              <button
                type="button"
                className="rounded-control px-2 py-1 text-sm hover:bg-canvas"
                onClick={() => setMobileOpen(false)}
              >
                {t('Close')}
              </button>
            </div>
            <div className="min-h-0 flex-1 overflow-y-auto">
              <StaffNav
                groups={groups}
                staffLabel={t('Staff')}
                collapsed={false}
                onCollapsedChange={() => undefined}
                onNavigate={() => setMobileOpen(false)}
                showCollapse={false}
              />
            </div>
          </aside>
        </div>
      ) : null}

      <div className="flex min-h-dvh min-w-0 flex-1 flex-col">
        <header className="flex items-center justify-between gap-3 border-b border-line bg-surface px-4 py-3 md:px-6">
          <button
            type="button"
            className="rounded-control border border-line px-3 py-1.5 text-sm md:hidden"
            aria-expanded={mobileOpen}
            aria-controls="mobile-nav"
            onClick={() => setMobileOpen(true)}
          >
            {t('Menu')}
          </button>
          <p className="hidden text-sm text-muted md:block">{t('Fleet')}</p>
          <UserMenu userId={user.id} name={user.name} email={user.email} />
        </header>
        <div className="min-w-0 flex-1 p-4 md:p-8">{children}</div>
      </div>
    </div>
  );
}
