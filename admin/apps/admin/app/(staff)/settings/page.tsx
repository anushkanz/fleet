import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { canOpen } from '@/lib/menu';
import type { Settings } from '@/lib/lists';
import { readUser } from '@/lib/session';
import { SettingsForm } from './form';

export default async function SettingsPage() {
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/settings')) notFound();

  const api = await staffApi();
  const { settings } = await api<{ settings: Settings }>('GET', '/settings');

  return (
    <main className="grid gap-6">
      <h1 className="text-2xl font-semibold">Settings</h1>
      <SettingsForm settings={settings} />
    </main>
  );
}
