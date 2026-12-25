import { getTranslator } from '@/lib/i18n';
import { HelpButton } from '../help-button';
import { SetPasswordForm } from './form';

export default async function SetPasswordPage({
  searchParams,
}: {
  searchParams: Promise<{ email?: string; token?: string }>;
}) {
  const t = await getTranslator();
  const { email = '', token = '' } = await searchParams;

  return (
    <main className="mx-auto grid min-h-dvh max-w-sm content-center gap-6 p-6">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">{t('Set password')}</h1>
          <p className="text-muted">{t('The link works once and then expires.')}</p>
        </div>
        <HelpButton screen="/set-password" />
      </div>
      <SetPasswordForm email={email} token={token} />
    </main>
  );
}
