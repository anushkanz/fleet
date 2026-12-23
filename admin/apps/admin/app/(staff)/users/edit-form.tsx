'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { updateUserAction } from '@/app/actions/users';
import type { StaffRole } from '@/lib/roles';
import type { ManagedUser } from '@/lib/users';
import { RoleSelect } from './role-select';

export function EditUserForm({ user, roles }: { user: ManagedUser; roles: StaffRole[] }) {
  const action = updateUserAction.bind(null, user.id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Name" name="name" defaultValue={user.name} autoComplete="name" required />
      <Field
        label="Email"
        name="email"
        type="email"
        defaultValue={user.email}
        autoComplete="off"
        required
      />
      <RoleSelect roles={roles} defaultValue={user.role} />
      <Button type="submit" busy={pending}>
        Save changes
      </Button>
    </form>
  );
}
