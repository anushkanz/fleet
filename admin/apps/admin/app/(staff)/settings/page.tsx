import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { canOpen } from '@/lib/menu';
import type { Settings } from '@/lib/lists';
import { readUser } from '@/lib/session';
import { SettingsForm } from './form';
import { ScreenHeading } from '../../screen-heading';

export default async function SettingsPage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/settings')) notFound();

  const api = await staffApi();
  const { settings } = await api<{ settings: Settings }>('GET', '/settings');

  return (
    <main className="grid gap-6">
      <ScreenHeading title={t('Settings')} screen="/settings" />
      <SettingsForm settings={settings} />
    </main>
  );
}
