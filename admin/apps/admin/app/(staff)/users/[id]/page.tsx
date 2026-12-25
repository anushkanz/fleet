import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { reactivateUserAction, resendInvitationAction } from '@/app/actions/users';
import { staffApi } from '@/lib/api';
import { canOpen } from '@/lib/menu';
import { isStaffRole, roleLabel } from '@/lib/roles';
import { readUser } from '@/lib/session';
import { assignableRoles, canManageTarget, type ManagedUser } from '@/lib/users';
import { DeactivateUserForm } from '../deactivate-form';
import { EditUserForm } from '../edit-form';
import { ScreenHeading } from '../../../screen-heading';

export default async function EditUserPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const actor = await readUser();
  if (!actor) redirect('/sign-in');
  if (!canOpen(actor.role, '/users')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let user: ManagedUser;
  try {
    ({ user } = await api<{ user: ManagedUser }>('GET', `/users/${id}`));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }
  if (!isStaffRole(user.role)) notFound();

  if (!canManageTarget(actor.role, user.role)) {
    return (
      <main className="grid gap-4">
        <ScreenHeading title={user.name} screen="/users/{id}" />
        <p>
          {user.email} · {t(roleLabel(user.role))}
        </p>
        <Notice look="warning">{t('Only a super admin can manage this account.')}</Notice>
        <p>
          <Link href="/users" className="text-accent underline">
            {t('Back to users')}
          </Link>
        </p>
      </main>
    );
  }

  return (
    <main className="grid gap-8">
      <div>
        <ScreenHeading title={t('Edit user')} screen="/users/{id}" />
        <p className="text-muted">
          {user.deactivated ? t('This account is deactivated.') : t('This account is active.')}
          {user.invitation_pending ? ` ${t('Invitation pending.')}` : ''}
        </p>
      </div>
      {done === 'invited' && <Notice look="success">{t('Invitation sent again.')}</Notice>}
      <EditUserForm user={user} roles={assignableRoles(actor.role)} />
      {user.invitation_pending && !user.deactivated && (
        <form action={resendInvitationAction.bind(null, user.id)}>
          <button type="submit" className="text-accent underline">
            {t('Resend invitation')}
          </button>
        </form>
      )}
      {user.deactivated ? (
        <form action={reactivateUserAction.bind(null, user.id)}>
          <button type="submit" className="text-accent underline">
            {t('Reactivate')}
          </button>
        </form>
      ) : (
        <DeactivateUserForm id={user.id} />
      )}
      <p>
        <Link href="/users" className="text-accent underline">
          {t('Back to users')}
        </Link>
      </p>
    </main>
  );
}
