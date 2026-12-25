import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { monthLabel, type ClosedMonth, type MonthChange } from '@/lib/months';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../screen-heading';
import { CloseMonthForm } from './close-form';
import { ReopenMonthForm } from './reopen-form';

const doneMessages: Record<string, string> = {
  closed: 'Month closed.',
  reopened: 'Month reopened.',
};

export default async function MonthsPage({
  searchParams,
}: {
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/months')) notFound();

  const { done } = await searchParams;
  const api = await staffApi();
  const [{ months }, { changes }] = await Promise.all([
    api<{ months: ClosedMonth[] }>('GET', '/months'),
    api<{ changes: MonthChange[] }>('GET', '/month-changes'),
  ]);
  const today = colomboToday();
  const year = Number(today.slice(0, 4));
  const month = Number(today.slice(5, 7));
  const canClose = user.role === 'transport_manager';

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Months')} screen="/months" />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      <p className="text-muted">
        {t(
          'A month is a calendar month in Asia/Colombo. Every expense in that month must be reviewed before it can be closed. After close, only a transport manager can change a trip, fuel fill, invoice or expense in that month, and a reason is required.',
        )}
      </p>
      {canClose && <CloseMonthForm year={year} month={month} />}
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Closed months')}</h2>
        {months.length === 0 ? (
          <p className="text-muted">{t('No month has been closed yet.')}</p>
        ) : (
          <ul className="grid gap-3">
            {months.map((entry) => (
              <li key={entry.id} className="grid gap-2 rounded-control border border-line p-3">
                <p>
                  {monthLabel(entry.year, entry.month)}
                  {entry.closed ? ` · ${t('Closed')}` : ` · ${t('Open')}`}
                  {` · ${entry.closed_by.name}`}
                </p>
                {canClose && entry.closed && <ReopenMonthForm id={entry.id} />}
              </li>
            ))}
          </ul>
        )}
      </section>
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Later changes')}</h2>
        {changes.length === 0 ? (
          <p className="text-muted">{t('No later changes.')}</p>
        ) : (
          <ul className="grid gap-2">
            {changes.map((change) => (
              <li key={change.id}>
                {monthLabel(change.year, change.month)} · {change.record_type} · {change.action} ·{' '}
                {change.reason} · {change.who.name}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
