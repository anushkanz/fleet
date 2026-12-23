'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { forgotPasswordAction } from '../actions/auth';

export function ForgotPasswordForm() {
  const [result, action, pending] = useActionState(forgotPasswordAction, null);

  return (
    <form action={action} className="grid gap-4">
      {result === 'sent' && (
        <Notice look="success">
          If that email is in the system, a password link has been sent.
        </Notice>
      )}
      {result && result !== 'sent' && <Notice look="danger">{result}</Notice>}
      <Field label="Email" name="email" type="email" autoComplete="username" required />
      <Button type="submit" busy={pending}>
        Send link
      </Button>
    </form>
  );
}
