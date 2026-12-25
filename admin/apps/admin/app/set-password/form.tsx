'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { setPasswordAction } from '../actions/auth';

export function SetPasswordForm({ email, token }: { email: string; token: string }) {
  const t = useT();
  const [error, action, pending] = useActionState(setPasswordAction, null);

  return (
    <form action={action} className="grid gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <input type="hidden" name="email" value={email} />
      <input type="hidden" name="token" value={token} />
      <Field label={t('Email')} name="email_display" type="email" defaultValue={email} readOnly />
      <Field
        label={t('New password')}
        name="password"
        type="password"
        autoComplete="new-password"
        required
      />
      <Field
        label={t('Repeat password')}
        name="password_confirmation"
        type="password"
        autoComplete="new-password"
        required
      />
      <Button type="submit" busy={pending}>
        {t('Set password')}
      </Button>
    </form>
  );
}
