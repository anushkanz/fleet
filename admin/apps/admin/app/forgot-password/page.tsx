import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { HelpButton } from '../help-button';
import { ForgotPasswordForm } from './form';

export default async function ForgotPasswordPage() {
  const t = await getTranslator();
  return (
    <main className="mx-auto grid min-h-dvh max-w-sm content-center gap-6 p-6">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">{t('Forgot password')}</h1>
          <p className="text-muted">
            {t('We will email a set-password link if the account is active.')}
          </p>
        </div>
        <HelpButton screen="/forgot-password" />
      </div>
      <ForgotPasswordForm />
      <p>
        <Link href="/sign-in" className="text-accent underline">
          {t('Back to sign in')}
        </Link>
      </p>
    </main>
  );
}
