'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { signInAction } from '../actions/auth';

export function SignInForm() {
  const t = useT();
  const [error, action, pending] = useActionState(signInAction, null);

  return (
    <form action={action} className="grid gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label={t('Email')} name="email" type="email" autoComplete="username" required />
      <Field
        label={t('Password')}
        name="password"
        type="password"
        autoComplete="current-password"
        required
      />
      <Button type="submit" busy={pending}>
        {t('Sign in')}
      </Button>
    </form>
  );
}
