import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { CreateVehicleForm } from '../create-form';
import { ScreenHeading } from '../../../screen-heading';

export default async function NewVehiclePage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/vehicles')) notFound();

  const api = await staffApi();
  const [types, groups, fuels] = await Promise.all([
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-types'),
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-groups'),
    api<{ items: ListItem[] }>('GET', '/lists/fuel-types'),
  ]);

  return (
    <main className="grid gap-6">
      <ScreenHeading title={t('Create vehicle')} screen="/vehicles/new" />
      <CreateVehicleForm types={types.items} groups={groups.items} fuels={fuels.items} />
      <p>
        <Link href="/vehicles" className="text-accent underline">
          {t('Back to vehicles')}
        </Link>
      </p>
    </main>
  );
}
