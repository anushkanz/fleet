'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createUserAction } from '@/app/actions/users';
import type { StaffRole } from '@/lib/roles';
import { RoleSelect } from './role-select';

export function CreateUserForm({ roles }: { roles: StaffRole[] }) {
  const t = useT();
  const [error, action, pending] = useActionState(createUserAction, null);

  return (
    <form action={action} className="grid max-w-md gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Name')} name="name" autoComplete="name" required />
      <Field label={t('Email')} name="email" type="email" autoComplete="off" required />
      <RoleSelect roles={roles} />
      <Button type="submit" busy={pending}>
        {t('Create user')}
      </Button>
    </form>
  );
}
