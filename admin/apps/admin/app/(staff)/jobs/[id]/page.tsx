import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { formatColombo, type Job } from '@/lib/jobs';
import { loadAssignmentChoices } from '@/lib/load-assignment';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { CancelJobForm } from '../cancel-form';
import { JobForm } from '../job-form';
import { ScreenHeading } from '../../../screen-heading';

const doneMessages: Record<string, string> = {
  created: 'Job assigned.',
  updated: 'Job updated.',
  cancelled: 'Job cancelled.',
};

export default async function JobPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/jobs')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let job: Job;
  try {
    ({ job } = await api<{ job: Job }>('GET', `/jobs/${id}`));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }
  const choices = await loadAssignmentChoices(api);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={job.purpose} screen="/jobs/{id}" />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      <dl className="grid gap-2 text-sm">
        <div>
          <dt className="text-muted">{t('Destination')}</dt>
          <dd>{job.destination}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Planned start')}</dt>
          <dd>{formatColombo(job.planned_start)}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Planned end')}</dt>
          <dd>{formatColombo(job.planned_end)}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Vehicle')}</dt>
          <dd>{job.vehicle.registration_number}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Driver')}</dt>
          <dd>{job.driver.name}</dd>
        </div>
      </dl>
      {job.cancelled ? (
        <Notice look="warning">
          {t('This job is cancelled')}
          {job.cancellation_reason ? `: ${job.cancellation_reason}` : '.'}
        </Notice>
      ) : (
        <>
          <JobForm job={job} vehicles={choices.vehicles} drivers={choices.drivers} />
          <CancelJobForm id={job.id} />
        </>
      )}
      <p>
        <Link href="/jobs" className="text-accent underline">
          {t('Back to jobs')}
        </Link>
      </p>
    </main>
  );
}
