import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { canOpen } from '@/lib/menu';
import { roleLabel } from '@/lib/roles';
import { readUser } from '@/lib/session';
import { canManageTarget, type ManagedUser } from '@/lib/users';
import { ScreenHeading } from '../../screen-heading';

const doneMessages: Record<string, string> = {
  created: 'User created. A set-password link was emailed.',
  updated: 'User updated.',
  deactivated: 'User deactivated.',
  reactivated: 'User reactivated.',
};

export default async function UsersPage({
  searchParams,
}: {
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const actor = await readUser();
  if (!actor) redirect('/sign-in');
  if (!canOpen(actor.role, '/users')) notFound();

  const { done } = await searchParams;
  const api = await staffApi();
  const { users } = await api<{ users: ManagedUser[] }>('GET', '/users');

  return (
    <main className="grid gap-6">
      <ScreenHeading
        title={t('Users')}
        screen="/users"
        action={
          <Link
            href="/users/new"
            className="inline-flex min-h-11 items-center rounded-control bg-accent px-4 font-medium text-accent-ink"
          >
            {t('Create user')}
          </Link>
        }
      />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      <ul className="grid gap-3">
        {users.map((user) => (
          <li key={user.id} className="rounded-control border border-line bg-surface p-4">
            <p className="font-medium">{user.name}</p>
            <p className="text-sm text-muted">{user.email}</p>
            <p className="text-sm">
              {t(roleLabel(user.role))}
              {user.deactivated ? ` · ${t('Deactivated')}` : ''}
              {user.invitation_pending ? ` · ${t('Invitation pending')}` : ''}
            </p>
            {canManageTarget(actor.role, user.role) ? (
              <p className="mt-2">
                <Link href={`/users/${user.id}`} className="text-accent underline">
                  {t('Edit')}
                </Link>
              </p>
            ) : (
              <p className="mt-2 text-sm text-muted">
                {t('Only a super admin can manage this account.')}
              </p>
            )}
          </li>
        ))}
      </ul>
    </main>
  );
}
