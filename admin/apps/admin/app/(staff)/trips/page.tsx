import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { colomboToday, type Job } from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { type Trip, type TripDriver } from '@/lib/trips';
import type { ListItem } from '@/lib/lists';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { PaperBook } from './paper-book';
import { PrintForm } from './print-form';

export default async function TripsPage({
  searchParams,
}: {
  searchParams: Promise<{ vehicle?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/trips')) notFound();

  const { vehicle: vehicleId } = await searchParams;
  const api = await staffApi();
  const [{ vehicles }, { drivers }, { jobs }, { trips }, { items: suppliers }] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ drivers: TripDriver[] }>('GET', '/drivers'),
    api<{ jobs: Job[] }>('GET', '/jobs'),
    api<{ trips: Trip[] }>('GET', '/trips'),
    api<{ items: ListItem[] }>('GET', '/lists/suppliers'),
  ]);
  const vehicle = vehicles.find((entry) => entry.id === vehicleId) ?? null;
  const waiting = trips.filter((trip) => trip.needs_review);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Trips')} screen="/trips" />
      <p className="text-muted">
        {t(
          'Enter the paper book one line at a time. Use the keyboard. A line may include litres and cost. A problem line stays marked and does not stop the rest.',
        )}
      </p>
      {waiting.length > 0 && (
        <Notice look="warning">
          {waiting.length === 1
            ? t('1 trip needs review.')
            : t(':count trips need review.').replace(':count', String(waiting.length))}
        </Notice>
      )}
      <PaperBook
        key={vehicle?.id ?? 'none'}
        userId={user.id}
        vehicle={vehicle}
        vehicles={vehicles}
        drivers={drivers}
        jobs={jobs}
        trips={trips}
        suppliers={suppliers}
        today={colomboToday()}
      />
      <PrintForm vehicles={vehicles} today={colomboToday()} />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Saved trips')}</h2>
        {trips.length === 0 ? (
          <p className="text-muted">{t('No trips yet.')}</p>
        ) : (
          <ul className="grid gap-2">
            {trips.map((trip) => (
              <li key={trip.id}>
                <Link href={`/trips/${trip.id}`} className="text-accent underline">
                  {trip.date} · {trip.vehicle.registration_number} · {trip.driver.name}
                </Link>
                {trip.needs_review ? ` · ${t('Needs review')}` : ''}
                {trip.cancelled ? ` · ${t('Cancelled')}` : ''}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
