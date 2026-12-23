'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { setPasswordAction } from '../actions/auth';

export function SetPasswordForm({ email, token }: { email: string; token: string }) {
  const [error, action, pending] = useActionState(setPasswordAction, null);

  return (
    <form action={action} className="grid gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <input type="hidden" name="email" value={email} />
      <input type="hidden" name="token" value={token} />
      <Field label="Email" name="email_display" type="email" defaultValue={email} readOnly />
      <Field
        label="New password"
        name="password"
        type="password"
        autoComplete="new-password"
        required
      />
      <Field
        label="Repeat password"
        name="password_confirmation"
        type="password"
        autoComplete="new-password"
        required
      />
      <Button type="submit" busy={pending}>
        Set password
      </Button>
    </form>
  );
}
