import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import { vehicleExpensePie } from '@/lib/report-charts';
import {
  chartValue,
  formatFigure,
  periodFromSearch,
  reportQuery,
  summaryFigureRows,
  type ReportSearch,
  type VehiclesReport,
} from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { ReportChart } from '../chart';
import { ReportExportPanel } from '../export-panel';
import { ReportFilters } from '../filters';
import { loadExports, loadLookups, loadReport } from '../load';
import { ReportNav } from '../nav';

export default async function VehicleReportsPage({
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
    loadReport<VehiclesReport>('/reports/vehicles', search),
    loadExports(),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Vehicle reports')} screen="/reports/vehicles" />
      <p className="text-muted">
        {t(
          'The same figures for each vehicle. Open a vehicle to see the entries and invoices behind its totals.',
        )}
      </p>
      <ReportNav current="/reports/vehicles" period={period} filters={filters} />
      <ReportFilters
        action="/reports/vehicles"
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
          <ReportChart
            title={t('This period compared with the previous period')}
            rows={loaded.report.vehicles.map((vehicle) => ({
              label: vehicle.registration_number,
              current: chartValue(vehicle.current, 'expense_total_cents'),
              previous: chartValue(vehicle.previous, 'expense_total_cents'),
              currentLabel: formatFigure('money', vehicle.current.expense_total_cents),
              previousLabel: formatFigure('money', vehicle.previous.expense_total_cents),
            }))}
            pies={[
              vehicleExpensePie(
                loaded.report.vehicles.map((vehicle) => ({
                  label: vehicle.registration_number,
                  current: chartValue(vehicle.current, 'expense_total_cents'),
                  previous: chartValue(vehicle.previous, 'expense_total_cents'),
                  currentLabel: formatFigure('money', vehicle.current.expense_total_cents),
                  previousLabel: formatFigure('money', vehicle.previous.expense_total_cents),
                })),
              ),
            ]}
            chart={search.chart}
            path="/reports/vehicles"
            query={reportQuery(period, filters)}
          />
          {loaded.report.vehicles.length === 0 ? (
            <p className="text-muted">{t('No vehicles.')}</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full min-w-[40rem] border-collapse text-left">
                <thead>
                  <tr className="border-b border-line">
                    <th className="py-2 pr-3 font-medium">{t('Vehicle')}</th>
                    {summaryFigureRows.map((row) => (
                      <th key={row.key} className="py-2 pr-3 font-medium">
                        {t(row.label)}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {loaded.report.vehicles.map((vehicle) => (
                    <tr key={vehicle.id} className="border-b border-line">
                      <td className="py-2 pr-3">
                        <Link
                          href={`/reports/vehicles/${vehicle.id}?${reportQuery(period, { group: filters.group, driver: filters.driver, chart: filters.chart })}`}
                          className="text-accent underline"
                        >
                          {vehicle.registration_number}
                        </Link>
                        <span className="text-muted"> · {vehicle.group.name}</span>
                      </td>
                      {summaryFigureRows.map((row) => (
                        <td key={row.key} className="py-2 pr-3">
                          <Link
                            href={`/reports/vehicles/${vehicle.id}?${reportQuery(period, { group: filters.group, driver: filters.driver, chart: filters.chart, open: row.open })}`}
                            className="text-accent underline"
                          >
                            {t(row.label)}: {formatFigure(row.kind, vehicle.current[row.key])}
                          </Link>
                          <span className="text-muted">
                            {' '}
                            · {t('previous')} {formatFigure(row.kind, vehicle.previous[row.key])}
                          </span>
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </>
      )}
      <ReportExportPanel
        report="vehicles"
        period={period}
        filters={filters}
        returnTo="/reports/vehicles"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
