import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { Button } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { fillsForVehicle, type FuelFill } from '@/lib/fuel';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { FuelList } from './fuel-list';

export default async function FuelPage({
  searchParams,
}: {
  searchParams: Promise<{ vehicle?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/fuel')) notFound();

  const { vehicle: vehicleId } = await searchParams;
  const api = await staffApi();
  const [{ vehicles }, { fuel }] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ fuel: FuelFill[] }>('GET', '/fuel'),
  ]);
  const vehicle = vehicles.find((entry) => entry.id === vehicleId) ?? null;
  const fills = vehicle ? fillsForVehicle(fuel, vehicle.id) : [];

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Fuel')} screen="/fuel" />
      <p className="text-muted">
        {t(
          'Choose a vehicle to see its fuel fills and km per litre. A fill can also be entered with a paper book line.',
        )}
      </p>
      <form method="get" className="grid max-w-md gap-2">
        <label htmlFor="vehicle" className="font-medium">
          {t('Vehicle')}
        </label>
        <select
          id="vehicle"
          name="vehicle"
          defaultValue={vehicle?.id ?? ''}
          className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        >
          <option value="">{t('Choose a vehicle')}</option>
          {vehicles
            .filter((entry) => !entry.cancelled)
            .map((entry) => (
              <option key={entry.id} value={entry.id}>
                {entry.registration_number}
              </option>
            ))}
        </select>
        <Button type="submit" look="secondary">
          {t('Show fills')}
        </Button>
      </form>
      {vehicle && <FuelList fills={fills} empty={'No fuel fills for this vehicle.'} />}
    </main>
  );
}
