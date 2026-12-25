import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import { periodFromSearch, type ReportSearch, type SummaryReport } from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../screen-heading';
import { ReportExportPanel } from './export-panel';
import { ReportFilters } from './filters';
import { loadExports, loadLookups, loadReport } from './load';
import { ReportNav } from './nav';
import { SummaryReportView } from './summary';

export default async function ReportsPage({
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
    loadReport<SummaryReport>('/reports/fleet', search),
    loadExports(),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Reports')} screen="/reports" />
      <p className="text-muted">
        {t(
          'Fleet summary for a period in Asia/Colombo, compared with the previous period of the same length. Open a total to see the entries and invoices behind it.',
        )}
      </p>
      <ReportNav current="/reports" period={period} filters={filters} />
      <ReportFilters
        action="/reports"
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
        <SummaryReportView
          report={loaded.report}
          lookups={lookups}
          role={user.role}
          path="/reports"
          period={period}
          filters={filters}
          open={search.open}
          chart={search.chart}
        />
      )}
      <ReportExportPanel
        report="fleet"
        period={period}
        filters={filters}
        returnTo="/reports"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
