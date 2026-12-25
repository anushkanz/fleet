'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { forgotPasswordAction } from '../actions/auth';

export function ForgotPasswordForm() {
  const t = useT();
  const [result, action, pending] = useActionState(forgotPasswordAction, null);

  return (
    <form action={action} className="grid gap-4">
      {result === 'sent' && (
        <Notice look="success">
          {t('If that email is in the system, a password link has been sent.')}
        </Notice>
      )}
      {result && result !== 'sent' && <Notice look="danger">{result}</Notice>}
      <Field label={t('Email')} name="email" type="email" autoComplete="username" required />
      <Button type="submit" busy={pending}>
        {t('Send link')}
      </Button>
    </form>
  );
}
