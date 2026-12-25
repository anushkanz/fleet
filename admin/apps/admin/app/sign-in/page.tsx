import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { HelpButton } from '../help-button';
import { SignInForm } from './form';

export default async function SignInPage() {
  const t = await getTranslator();
  return (
    <main className="mx-auto grid min-h-dvh max-w-sm content-center gap-6 p-6">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">{t('Fleet')}</h1>
          <p className="text-muted">{t('Sign in with your staff email and password.')}</p>
        </div>
        <HelpButton screen="/sign-in" />
      </div>
      <SignInForm />
      <p>
        <Link href="/forgot-password" className="text-accent underline">
          {t('Forgot password')}
        </Link>
      </p>
    </main>
  );
}
