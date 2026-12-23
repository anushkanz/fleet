import Link from 'next/link';
import { redirect } from 'next/navigation';
import type { ReactNode } from 'react';
import { signOutAction } from '../actions/auth';
import { menuFor } from '@/lib/menu';
import { roleLabel } from '@/lib/roles';
import { readUser } from '@/lib/session';

export default async function StaffLayout({ children }: { children: ReactNode }) {
  const user = await readUser();
  if (!user) redirect('/sign-in');

  const items = menuFor(user.role);

  return (
    <div className="min-h-dvh md:grid md:grid-cols-[16rem_1fr]">
      <aside className="border-b border-line bg-surface p-4 md:border-r md:border-b-0">
        <p className="text-lg font-semibold">Fleet</p>
        <p className="text-sm text-muted">
          {user.name} · {roleLabel(user.role)}
        </p>
        <nav aria-label="Staff" className="mt-4 flex flex-wrap gap-2 md:grid">
          {items.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              className="rounded-control px-3 py-2 hover:bg-canvas"
            >
              {item.label}
            </Link>
          ))}
        </nav>
        <form action={signOutAction} className="mt-4">
          <button type="submit" className="text-sm text-accent underline">
            Sign out
          </button>
        </form>
      </aside>
      <div className="p-4 md:p-8">{children}</div>
    </div>
  );
}
