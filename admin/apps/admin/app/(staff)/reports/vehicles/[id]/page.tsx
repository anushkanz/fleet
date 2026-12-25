import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { ApiError } from '@fleet/api-client';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import { periodFromSearch, type ReportSearch, type SummaryReport } from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../../screen-heading';
import { ReportExportPanel } from '../../export-panel';
import { ReportFilters } from '../../filters';
import { loadExports, loadLookups, loadReport } from '../../load';
import { ReportNav } from '../../nav';
import { SummaryReportView } from '../../summary';

export default async function VehicleReportPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<ReportSearch>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/reports')) notFound();

  const { id } = await params;
  const search = await searchParams;
  const period = periodFromSearch(search);
  const filters = {
    group: search.group,
    driver: search.driver,
    chart: search.chart,
  };

  let lookups;
  let loaded;
  let exports;
  try {
    [lookups, loaded, exports] = await Promise.all([
      loadLookups(),
      loadReport<SummaryReport>(`/reports/vehicles/${id}`, search, { vehicle: id }),
      loadExports(),
    ]);
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  const title =
    'error' in loaded
      ? t('Vehicle report')
      : (loaded.report.vehicle?.registration_number ?? t('Vehicle report'));

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={title} screen="/reports/vehicles/{id}" />
      <p className="text-muted">
        {t('Figures for this vehicle. Open a total to see the entries and invoices behind it.')}
      </p>
      <ReportNav
        current="/reports/vehicles"
        period={period}
        filters={{ ...filters, vehicle: id }}
      />
      <ReportFilters
        action={`/reports/vehicles/${id}`}
        period={period}
        lookups={lookups}
        group={search.group}
        driver={search.driver}
        chart={search.chart}
        hideVehicle
      />
      {'error' in loaded ? (
        <Notice look="danger">{loaded.error}</Notice>
      ) : (
        <SummaryReportView
          report={loaded.report}
          lookups={lookups}
          role={user.role}
          path={`/reports/vehicles/${id}`}
          period={period}
          filters={filters}
          open={search.open}
          chart={search.chart}
        />
      )}
      <ReportExportPanel
        report="vehicle"
        period={period}
        filters={{ ...filters, vehicle: id }}
        returnTo={`/reports/vehicles/${id}`}
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
