import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { loadAssignmentChoices } from '@/lib/load-assignment';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { JobForm } from '../job-form';
import { ScreenHeading } from '../../../screen-heading';

export default async function NewJobPage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/jobs')) notFound();

  const api = await staffApi();
  const choices = await loadAssignmentChoices(api);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Assign job')} screen="/jobs/new" />
      {choices.vehicles.length === 0 || choices.drivers.length === 0 ? (
        <p className="text-muted">{t('Add a vehicle and a driver before assigning a job.')}</p>
      ) : (
        <JobForm vehicles={choices.vehicles} drivers={choices.drivers} />
      )}
      <p>
        <Link href="/jobs" className="text-accent underline">
          {t('Back to jobs')}
        </Link>
      </p>
    </main>
  );
}
