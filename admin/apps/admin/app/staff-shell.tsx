import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import type { ReactNode } from 'react';
import { LanguageForm } from './language-form';
import { SignOutForm } from './sign-out-form';
import { menuFor } from '@/lib/menu';
import { roleLabel } from '@/lib/roles';
import type { StaffUser } from '@/lib/session';

export async function StaffShell({ user, children }: { user: StaffUser; children: ReactNode }) {
  const t = await getTranslator();
  const items = menuFor(user.role);

  return (
    <div className="min-h-dvh md:grid md:grid-cols-[16rem_1fr]">
      <aside className="border-b border-line bg-surface p-4 md:border-r md:border-b-0">
        <p className="text-lg font-semibold">{t('Fleet')}</p>
        <p className="text-sm text-muted">
          {user.name} · {t(roleLabel(user.role))}
        </p>
        <LanguageForm language={user.language} />
        <nav aria-label={t('Staff')} className="mt-4 flex flex-wrap gap-2 md:grid">
          {items.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              className="rounded-control px-3 py-2 hover:bg-canvas"
            >
              {t(item.label)}
            </Link>
          ))}
        </nav>
        <SignOutForm userId={user.id} />
      </aside>
      <div className="min-w-0 p-4 md:p-8">{children}</div>
    </div>
  );
}
