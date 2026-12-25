import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { canOpen } from '@/lib/menu';
import type { ServiceRecord } from '@/lib/services';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { CancelRecordForm } from '../cancel-forms';

const doneMessages: Record<string, string> = {
  recorded: 'Service record saved.',
  cancelled: 'Service record cancelled.',
};

export default async function ServiceRecordPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/services')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let record: ServiceRecord;
  try {
    ({ service_record: record } = await api<{ service_record: ServiceRecord }>(
      'GET',
      `/service-records/${id}`,
    ));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading
        title={`${record.serviced_on} · ${record.vehicle.registration_number}`}
        screen="/services/{id}"
      />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      <dl className="grid gap-2 text-sm">
        <div>
          <dt className="text-muted">{t('Service plan')}</dt>
          <dd>{record.plan.name}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Service mileage')}</dt>
          <dd>
            {record.mileage} {t('km')}
          </dd>
        </div>
        <div>
          <dt className="text-muted">{t('Work done')}</dt>
          <dd>{record.work_done}</dd>
        </div>
      </dl>
      {record.cancelled ? (
        <Notice look="warning">
          {t('This service record is cancelled')}
          {record.cancellation_reason ? `: ${record.cancellation_reason}` : '.'}
        </Notice>
      ) : (
        <CancelRecordForm id={record.id} />
      )}
      <p>
        <Link href="/services" className="text-accent underline">
          {t('Back to services')}
        </Link>
      </p>
    </main>
  );
}
