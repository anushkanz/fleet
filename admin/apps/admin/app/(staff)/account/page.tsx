import { getTranslator } from '@/lib/i18n';
import { redirect } from 'next/navigation';
import { LanguageForm } from '../../language-form';
import { ScreenHeading } from '../../screen-heading';
import { roleLabel } from '@/lib/roles';
import { readUser } from '@/lib/session';

export default async function AccountPage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');

  return (
    <main className="grid gap-6">
      <ScreenHeading title={t('Account')} screen="/account" />
      <dl className="grid max-w-sm gap-4">
        <div>
          <dt className="text-sm text-muted">{t('Name')}</dt>
          <dd className="font-medium">{user.name}</dd>
        </div>
        <div>
          <dt className="text-sm text-muted">{t('Email')}</dt>
          <dd className="font-medium">{user.email}</dd>
        </div>
        <div>
          <dt className="text-sm text-muted">{t('Role')}</dt>
          <dd className="font-medium">{t(roleLabel(user.role))}</dd>
        </div>
      </dl>
      <LanguageForm language={user.language} />
    </main>
  );
}
