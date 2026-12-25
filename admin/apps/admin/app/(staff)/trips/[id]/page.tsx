import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import type { Job } from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { mismatchLabel, tripUseLabel, type Trip, type TripDriver } from '@/lib/trips';
import type { Vehicle } from '@/lib/vehicles';
import { OpenFileButton } from '../../vehicles/open-file-button';
import { ScreenHeading } from '../../../screen-heading';
import { CancelTripForm } from '../cancel-form';
import { ReviewTripForm } from '../review-form';
import { TripForm } from '../trip-form';

const doneMessages: Record<string, string> = {
  updated: 'Trip updated.',
  cancelled: 'Trip cancelled.',
  reviewed: 'Trip reviewed.',
};

export default async function TripPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/trips')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let trip: Trip;
  try {
    ({ trip } = await api<{ trip: Trip }>('GET', `/trips/${id}`));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  const canCorrect = !trip.cancelled && (!trip.reviewed || user.role === 'transport_manager');
  const [{ vehicles }, { drivers }, { jobs }] = canCorrect
    ? await Promise.all([
        api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
        api<{ drivers: TripDriver[] }>('GET', '/drivers'),
        api<{ jobs: Job[] }>('GET', '/jobs'),
      ])
    : [{ vehicles: [] }, { drivers: [] }, { jobs: [] }];

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading
        title={`${trip.date} · ${trip.vehicle.registration_number}`}
        screen="/trips/{id}"
      />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      {trip.needs_review && (
        <Notice look="warning">
          {t('This trip needs review. The photo stays as evidence until then.')}
        </Notice>
      )}
      <dl className="grid gap-2 text-sm">
        <div>
          <dt className="text-muted">{t('Driver')}</dt>
          <dd>{trip.driver.name}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Mileage')}</dt>
          <dd>
            {trip.start_mileage} km to {trip.end_mileage} km
          </dd>
        </div>
        <div>
          <dt className="text-muted">{t('Details')}</dt>
          <dd>{trip.details}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Use')}</dt>
          <dd>{t(tripUseLabel(trip.use))}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Job')}</dt>
          <dd>{trip.job?.purpose ?? t('None')}</dd>
        </div>
        {trip.mismatch_reason && (
          <div>
            <dt className="text-muted">{t('Mismatch')}</dt>
            <dd>{t(mismatchLabel(trip.mismatch_reason))}</dd>
          </div>
        )}
        <div>
          <dt className="text-muted">{t('Photo')}</dt>
          <dd>
            {trip.photo ? (
              <span className="grid gap-2">
                {trip.photo.original_name}
                <OpenFileButton fileId={trip.photo.id} />
              </span>
            ) : (
              t('None')
            )}
          </dd>
        </div>
      </dl>
      {trip.cancelled ? (
        <Notice look="warning">
          {t('This trip is cancelled')}
          {trip.cancellation_reason ? `: ${trip.cancellation_reason}` : '.'}
        </Notice>
      ) : (
        <>
          {user.role === 'transport_manager' && trip.needs_review && (
            <ReviewTripForm id={trip.id} />
          )}
          {canCorrect && <TripForm trip={trip} vehicles={vehicles} drivers={drivers} jobs={jobs} />}
          {canCorrect && <CancelTripForm id={trip.id} />}
        </>
      )}
      <p>
        <Link href="/trips" className="text-accent underline">
          {t('Back to trips')}
        </Link>
      </p>
    </main>
  );
}
