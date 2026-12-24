'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { signInAction } from '../actions/auth';

export function SignInForm() {
  const [error, action, pending] = useActionState(signInAction, null);

  return (
    <form action={action} className="grid gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Email" name="email" type="email" autoComplete="username" required />
      <Field
        label="Password"
        name="password"
        type="password"
        autoComplete="current-password"
        required
      />
      <Button type="submit" busy={pending}>
        Sign in
      </Button>
    </form>
  );
}
