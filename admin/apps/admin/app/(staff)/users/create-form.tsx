'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createUserAction } from '@/app/actions/users';
import type { StaffRole } from '@/lib/roles';
import { RoleSelect } from './role-select';

export function CreateUserForm({ roles }: { roles: StaffRole[] }) {
  const [error, action, pending] = useActionState(createUserAction, null);

  return (
    <form action={action} className="grid max-w-md gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Name" name="name" autoComplete="name" required />
      <Field label="Email" name="email" type="email" autoComplete="off" required />
      <RoleSelect roles={roles} />
      <Button type="submit" busy={pending}>
        Create user
      </Button>
    </form>
  );
}
