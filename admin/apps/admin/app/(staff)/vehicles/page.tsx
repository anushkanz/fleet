import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Button } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { filterVehicles, statusLabel, vehicleStatuses, type Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';

export default async function VehiclesPage({
  searchParams,
}: {
  searchParams: Promise<{ q?: string; status?: string; type?: string; group?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/vehicles')) notFound();

  const filters = await searchParams;
  const api = await staffApi();
  const [{ vehicles }, types, groups] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-types'),
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-groups'),
  ]);
  const shown = filterVehicles(vehicles, filters);

  return (
    <main className="grid gap-6">
      <ScreenHeading
        title={t('Vehicles')}
        screen="/vehicles"
        action={
          <Link
            href="/vehicles/new"
            className="inline-flex min-h-11 items-center rounded-control bg-accent px-4 font-medium text-accent-ink"
          >
            {t('Create vehicle')}
          </Link>
        }
      />
      <form
        method="get"
        className="grid gap-3 rounded-control border border-line bg-surface p-4 md:grid-cols-4"
      >
        <label className="grid gap-1">
          <span className="font-medium">{t('Search')}</span>
          <input
            name="q"
            defaultValue={filters.q ?? ''}
            className="min-h-11 rounded-control border border-line bg-surface px-3"
          />
        </label>
        <label className="grid gap-1">
          <span className="font-medium">{t('Status')}</span>
          <select
            name="status"
            defaultValue={filters.status ?? ''}
            className="min-h-11 rounded-control border border-line bg-surface px-3"
          >
            <option value="">{t('Any status')}</option>
            {vehicleStatuses.map((item) => (
              <option key={item.value} value={item.value}>
                {t(item.label)}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1">
          <span className="font-medium">{t('Type')}</span>
          <select
            name="type"
            defaultValue={filters.type ?? ''}
            className="min-h-11 rounded-control border border-line bg-surface px-3"
          >
            <option value="">{t('Any type')}</option>
            {types.items.map((item) => (
              <option key={item.id} value={item.id}>
                {item.name}
              </option>
            ))}
          </select>
        </label>
        <label className="grid gap-1">
          <span className="font-medium">{t('Group')}</span>
          <select
            name="group"
            defaultValue={filters.group ?? ''}
            className="min-h-11 rounded-control border border-line bg-surface px-3"
          >
            <option value="">{t('Any group')}</option>
            {groups.items.map((item) => (
              <option key={item.id} value={item.id}>
                {item.name}
              </option>
            ))}
          </select>
        </label>
        <div className="md:col-span-4">
          <Button type="submit">{t('Filter')}</Button>
        </div>
      </form>
      {shown.length === 0 ? (
        <p className="text-muted">{t('No vehicles match.')}</p>
      ) : (
        <ul className="grid gap-3">
          {shown.map((vehicle) => (
            <li key={vehicle.id} className="rounded-control border border-line bg-surface p-4">
              <p className="font-medium">{vehicle.registration_number}</p>
              <p className="text-sm text-muted">
                {vehicle.vehicle_type.name} · {vehicle.vehicle_group.name} ·{' '}
                {vehicle.fuel_type.name}
              </p>
              <p className="text-sm">
                {t(statusLabel(vehicle.status))}
                {vehicle.cancelled ? ` · ${t('Cancelled')}` : ''}
                {` · ${vehicle.current_mileage} km`}
              </p>
              <p className="mt-2">
                <Link href={`/vehicles/${vehicle.id}`} className="text-accent underline">
                  {t('Open')}
                </Link>
              </p>
            </li>
          ))}
        </ul>
      )}
    </main>
  );
}
