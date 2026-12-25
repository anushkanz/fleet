import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { formatCostLkr } from '@/lib/fuel';
import { claimStatusLabel, fineStatusLabel, issuedByLabel, type Incident } from '@/lib/incidents';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { OpenFileButton } from '../../vehicles/open-file-button';
import { CancelIncidentForm, ClaimStatusForms, FineStatusForms } from '../status-forms';

const doneMessages: Record<string, string> = {
  created: 'Incident saved.',
  paid: 'Fine marked paid.',
  court: 'Fine marked court appearance needed.',
  closed: 'Fine closed without payment.',
  claimed: 'Claim marked claimed.',
  'got-paid': 'Claim marked got paid.',
  refused: 'Claim refused.',
  cancelled: 'Incident cancelled.',
};

export default async function IncidentPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/incidents')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let incident: Incident;
  try {
    ({ incident } = await api<{ incident: Incident }>('GET', `/incidents/${id}`));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading
        title={`${incident.date} · ${incident.vehicle.registration_number}`}
        screen="/incidents/{id}"
      />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      <dl className="grid gap-2 text-sm">
        <div>
          <dt className="text-muted">{t('Driver')}</dt>
          <dd>{incident.driver.name}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Place')}</dt>
          <dd>{incident.place}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Description')}</dt>
          <dd>{incident.description}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Police station')}</dt>
          <dd>{incident.police_station}</dd>
        </div>
      </dl>
      {incident.files.length > 0 && (
        <section className="grid gap-2">
          <h2 className="text-lg font-medium">{t('Files')}</h2>
          {incident.files.map((file) => (
            <OpenFileButton key={file.id} fileId={file.id} />
          ))}
        </section>
      )}
      {incident.fine && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">{t('Fine')}</h2>
          <p>
            {t('Fine amount LKR')}: {formatCostLkr(incident.fine.amount)} ·{' '}
            {t(issuedByLabel(incident.fine.issued_by))} · {incident.fine.supplier.name} ·{' '}
            {t(fineStatusLabel(incident.fine.status))}
          </p>
          {incident.fine.expense && (
            <p>
              {t('Expense amount LKR')}: {formatCostLkr(incident.fine.expense.amount)}
            </p>
          )}
          {incident.fine.close_details && <p>{incident.fine.close_details}</p>}
          <OpenFileButton fileId={incident.fine.photo.id} />
          {!incident.cancelled && (
            <FineStatusForms id={incident.id} status={incident.fine.status} />
          )}
        </section>
      )}
      {incident.claim && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">{t('Claim')}</h2>
          <p>{t(claimStatusLabel(incident.claim.status))}</p>
          {!incident.cancelled && (
            <ClaimStatusForms id={incident.id} status={incident.claim.status} />
          )}
        </section>
      )}
      {incident.cancelled ? (
        <Notice look="warning">
          {t('This incident is cancelled')}
          {incident.cancellation_reason ? `: ${incident.cancellation_reason}` : '.'}
        </Notice>
      ) : (
        <CancelIncidentForm id={incident.id} />
      )}
      <p>
        <Link href="/incidents" className="text-accent underline">
          {t('Back to incidents')}
        </Link>
      </p>
    </main>
  );
}
