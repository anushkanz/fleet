import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import type { Repair } from '@/lib/repairs';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { CancelRepairForm } from '../cancel-form';
import { CloseRepairForm } from '../close-form';
import { GarageBillForm } from '../garage-bill-form';

const doneMessages: Record<string, string> = {
  opened: 'Repair opened.',
  closed: 'Repair closed.',
  cancelled: 'Repair cancelled.',
  bill: 'Garage bill saved.',
};

export default async function RepairPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/repairs')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let repair: Repair;
  try {
    ({ repair } = await api<{ repair: Repair }>('GET', `/repairs/${id}`));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  const [{ items: categories }, { items: suppliers }] = repair.open
    ? await Promise.all([
        api<{ items: ListItem[] }>('GET', '/lists/expense-categories'),
        api<{ items: ListItem[] }>('GET', '/lists/suppliers'),
      ])
    : [{ items: [] }, { items: [] }];

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading
        title={`${repair.started_on} · ${repair.vehicle.registration_number}`}
        screen="/repairs/{id}"
      />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      {repair.open && (
        <Notice look="warning">{t('This repair is open. The vehicle is unavailable.')}</Notice>
      )}
      <dl className="grid gap-2 text-sm">
        <div>
          <dt className="text-muted">{t('Garage')}</dt>
          <dd>{repair.garage.name}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Work done')}</dt>
          <dd>{repair.work_done}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('Parts')}</dt>
          <dd>{repair.parts}</dd>
        </div>
        <div>
          <dt className="text-muted">{t('End date')}</dt>
          <dd>{repair.ended_on ?? t('Open')}</dd>
        </div>
      </dl>
      <section className="grid gap-2">
        <h2 className="text-lg font-medium">{t('Garage bills')}</h2>
        {repair.invoices.length === 0 ? (
          <p className="text-muted">{t('No garage bill yet.')}</p>
        ) : (
          <ul className="grid gap-2">
            {repair.invoices.map((invoice) => (
              <li key={invoice.id}>
                {invoice.number}
                {invoice.cancelled ? ` · ${t('Cancelled')}` : ''}
              </li>
            ))}
          </ul>
        )}
      </section>
      {repair.cancelled ? (
        <Notice look="warning">
          {t('This repair is cancelled')}
          {repair.cancellation_reason ? `: ${repair.cancellation_reason}` : '.'}
        </Notice>
      ) : (
        <>
          {repair.open && (
            <GarageBillForm
              repairId={repair.id}
              vehicleId={repair.vehicle.id}
              categories={categories}
              suppliers={suppliers}
              today={colomboToday()}
            />
          )}
          {repair.open && <CloseRepairForm id={repair.id} today={colomboToday()} />}
          <CancelRepairForm id={repair.id} />
        </>
      )}
      <p>
        <Link href="/repairs" className="text-accent underline">
          {t('Back to repairs')}
        </Link>
      </p>
    </main>
  );
}
