'use client';

import { useT } from '@/app/i18n-provider';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { PanelLeftClose, PanelLeftOpen } from 'lucide-react';
import { NavIconGlyph } from './nav-icon';
import { setNavCollapsedAction } from './actions/nav';
import type { MenuGroup } from '@/lib/menu';

function isActive(pathname: string, href: string): boolean {
  return pathname === href || (href !== '/' && pathname.startsWith(`${href}/`));
}

export function StaffNav({
  groups,
  staffLabel,
  collapsed,
  onCollapsedChange,
  onNavigate,
  showCollapse,
}: {
  groups: MenuGroup[];
  staffLabel: string;
  collapsed: boolean;
  onCollapsedChange: (collapsed: boolean) => void;
  onNavigate?: () => void;
  showCollapse: boolean;
}) {
  const t = useT();
  const pathname = usePathname();

  async function toggleCollapsed() {
    const next = !collapsed;
    onCollapsedChange(next);
    await setNavCollapsedAction(next);
  }

  return (
    <div className="flex h-full flex-col gap-4 p-4">
      <div className="flex items-start justify-between gap-2">
        {!collapsed ? (
          <p className="text-lg font-semibold">{t('Fleet')}</p>
        ) : (
          <p className="sr-only">{t('Fleet')}</p>
        )}
        {showCollapse ? (
          <button
            type="button"
            className="inline-flex size-9 items-center justify-center rounded-control border border-line text-muted hover:bg-canvas"
            onClick={() => {
              void toggleCollapsed();
            }}
            aria-pressed={collapsed}
            aria-label={collapsed ? t('Expand menu') : t('Collapse menu')}
          >
            {collapsed ? (
              <PanelLeftOpen aria-hidden className="size-4" />
            ) : (
              <PanelLeftClose aria-hidden className="size-4" />
            )}
          </button>
        ) : null}
      </div>
      <nav aria-label={staffLabel} className="flex flex-1 flex-col gap-4 overflow-y-auto">
        {groups.map((group) => (
          <div key={group.id} className="grid gap-1">
            {group.label && !collapsed ? (
              <p className="px-2 text-xs font-medium tracking-wide text-muted uppercase">
                {t(group.label)}
              </p>
            ) : group.label ? (
              <p className="sr-only">{t(group.label)}</p>
            ) : null}
            {group.items.map((item) => {
              const active = isActive(pathname, item.href);
              const label = t(item.label);
              return (
                <Link
                  key={item.href}
                  href={item.href}
                  title={collapsed ? label : undefined}
                  onClick={onNavigate}
                  className={`flex items-center gap-2 rounded-control px-2 py-2 text-sm hover:bg-canvas ${
                    active ? 'bg-canvas font-medium text-accent' : ''
                  } ${collapsed ? 'justify-center' : ''}`}
                >
                  <NavIconGlyph name={item.icon} className="size-4 shrink-0" />
                  {collapsed ? <span className="sr-only">{label}</span> : <span>{label}</span>}
                </Link>
              );
            })}
          </div>
        ))}
      </nav>
    </div>
  );
}
