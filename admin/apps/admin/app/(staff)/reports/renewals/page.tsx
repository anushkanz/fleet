import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { documentTypeLabel } from '@/lib/documents';
import { canOpen } from '@/lib/menu';
import {
  periodFromSearch,
  reportQuery,
  type RenewalsReport,
  type ReportSearch,
} from '@/lib/reports';
import { comparisonPie } from '@/lib/report-charts';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { ReportChart } from '../chart';
import { ReportExportPanel } from '../export-panel';
import { ReportFilters } from '../filters';
import { loadExports, loadLookups, loadReport } from '../load';
import { ReportNav } from '../nav';

export default async function RenewalsReportsPage({
  searchParams,
}: {
  searchParams: Promise<ReportSearch>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/reports')) notFound();

  const search = await searchParams;
  const period = periodFromSearch(search);
  const filters = {
    vehicle: search.vehicle,
    group: search.group,
    driver: search.driver,
    chart: search.chart,
  };
  const [lookups, loaded, exports] = await Promise.all([
    loadLookups(),
    loadReport<RenewalsReport>('/reports/renewals', search),
    loadExports(),
  ]);
  const renewalRows =
    'error' in loaded
      ? []
      : [
          {
            label: t('Due in 7 days'),
            current: loaded.report.current.expiring_7,
            previous: 0,
            currentLabel: String(loaded.report.current.expiring_7),
            previousLabel: '0',
          },
          {
            label: t('Due in 14 days'),
            current: loaded.report.current.expiring_14,
            previous: 0,
            currentLabel: String(loaded.report.current.expiring_14),
            previousLabel: '0',
          },
          {
            label: t('Due in 30 days'),
            current: loaded.report.current.expiring_30,
            previous: 0,
            currentLabel: String(loaded.report.current.expiring_30),
            previousLabel: '0',
          },
        ];

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Renewals due')} screen="/reports/renewals" />
      <p className="text-muted">
        {t(
          'Current documents due in 30, 14 or 7 days. Dates are Asia/Colombo. The list is as of today, not the chosen period.',
        )}
      </p>
      <ReportNav current="/reports/renewals" period={period} filters={filters} />
      <ReportFilters
        action="/reports/renewals"
        period={period}
        lookups={lookups}
        vehicle={search.vehicle}
        group={search.group}
        driver={search.driver}
        chart={search.chart}
      />
      {'error' in loaded ? (
        <Notice look="danger">{loaded.error}</Notice>
      ) : (
        <>
          <p className="text-sm text-muted">
            {t('As of')} {loaded.report.as_of}.
          </p>
          <ReportChart
            title={t('Documents due')}
            rows={renewalRows}
            pies={[comparisonPie(t('Documents due'), renewalRows)]}
            chart={search.chart}
            path="/reports/renewals"
            query={reportQuery(period, filters)}
          />
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Documents')}</h2>
            {loaded.report.documents.length === 0 ? (
              <p className="text-muted">{t('No renewals due.')}</p>
            ) : (
              <ul className="grid gap-2">
                {loaded.report.documents.map((document) => (
                  <li key={document.id}>
                    {document.registration_number} · {t(documentTypeLabel(document.type))} ·{' '}
                    {document.number} · {t('expires')} {document.expires_on}
                  </li>
                ))}
              </ul>
            )}
          </section>
        </>
      )}
      <ReportExportPanel
        report="renewals"
        period={period}
        filters={filters}
        returnTo="/reports/renewals"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
