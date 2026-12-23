import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { assignableRoles } from '@/lib/users';
import { CreateUserForm } from '../create-form';
import { ScreenHeading } from '../../../screen-heading';

export default async function NewUserPage() {
  const actor = await readUser();
  if (!actor) redirect('/sign-in');
  if (!canOpen(actor.role, '/users')) notFound();

  return (
    <main className="grid gap-6">
      <div>
        <ScreenHeading title="Create user" screen="/users/new" />
        <p className="text-muted">The user is emailed a link to set a password.</p>
      </div>
      <CreateUserForm roles={assignableRoles(actor.role)} />
      <p>
        <Link href="/users" className="text-accent underline">
          Back to users
        </Link>
      </p>
    </main>
  );
}
