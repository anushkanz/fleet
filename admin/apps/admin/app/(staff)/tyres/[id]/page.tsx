import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { partKindLabel, partStatusLabel, type VehiclePart } from '@/lib/parts';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { CancelPartForm } from '../cancel-form';
import { ReplaceForm } from '../replace-form';

const doneMessages: Record<string, string> = {
  fitted: 'Tyre or battery saved.',
  replaced: 'Replacement saved.',
  cancelled: 'Tyre or battery cancelled.',
};

export default async function TyrePage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/tyres')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let part: VehiclePart;
  try {
    ({ vehicle_part: part } = await api<{ vehicle_part: VehiclePart }>(
      'GET',
      `/vehicle-parts/${id}`,
    ));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  const current = !part.cancelled && !part.replaced;

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading
        title={`${part.vehicle.registration_number} · ${t(partKindLabel(part.kind))}`}
        screen="/tyres/{id}"
      />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      <dl className="grid gap-2 text-sm">
        <div>
          <dt className="text-muted">{t('Position')}</dt>
          <dd>{part.position}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Fitted date')}</dt>
          <dd>{part.fitted_on}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Fitted mileage')}</dt>
          <dd>
            {part.fitted_mileage} {t('km')}
          </dd>
        </div>
        <div>
          <dt className="text-muted">{t('Life')}</dt>
          <dd>
            {part.life_km} {t('km')} · {part.life_months} {t('months')}
          </dd>
        </div>
        <div>
          <dt className="text-muted">{t('End of life')}</dt>
          <dd>
            {part.end_on} · {part.end_mileage} {t('km')} · {t(partStatusLabel(part.status))}
          </dd>
        </div>
      </dl>
      {part.replaced && (
        <Notice look="warning">
          {t('This tyre or battery has been replaced.')}
          {part.replaced_by ? (
            <>
              {' '}
              <Link href={`/tyres/${part.replaced_by}`} className="text-accent underline">
                {t('Open replacement')}
              </Link>
            </>
          ) : null}
        </Notice>
      )}
      {part.cancelled ? (
        <Notice look="warning">
          {t('This tyre or battery is cancelled')}
          {part.cancellation_reason ? `: ${part.cancellation_reason}` : '.'}
        </Notice>
      ) : (
        <CancelPartForm id={part.id} />
      )}
      {current && <ReplaceForm id={part.id} today={colomboToday()} position={part.position} />}
      <p>
        <Link href="/tyres" className="text-accent underline">
          {t('Back to tyres and batteries')}
        </Link>
      </p>
    </main>
  );
}
