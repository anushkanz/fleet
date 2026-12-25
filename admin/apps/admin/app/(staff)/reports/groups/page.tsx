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
  type GroupsReport,
  type ReportSearch,
} from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { ReportChart } from '../chart';
import { ReportExportPanel } from '../export-panel';
import { ReportFilters } from '../filters';
import { loadExports, loadLookups, loadReport } from '../load';
import { ReportNav } from '../nav';

export default async function GroupReportsPage({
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
    loadReport<GroupsReport>('/reports/groups', search),
    loadExports(),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Group reports')} screen="/reports/groups" />
      <p className="text-muted">
        {t(
          'The same figures for each vehicle group. Open a total to see the fleet entries and invoices for that group.',
        )}
      </p>
      <ReportNav current="/reports/groups" period={period} filters={filters} />
      <ReportFilters
        action="/reports/groups"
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
            rows={loaded.report.groups.map((group) => ({
              label: group.name,
              current: chartValue(group.current, 'expense_total_cents'),
              previous: chartValue(group.previous, 'expense_total_cents'),
              currentLabel: formatFigure('money', group.current.expense_total_cents),
              previousLabel: formatFigure('money', group.previous.expense_total_cents),
            }))}
            pies={[
              vehicleExpensePie(
                loaded.report.groups.map((group) => ({
                  label: group.name,
                  current: chartValue(group.current, 'expense_total_cents'),
                  previous: chartValue(group.previous, 'expense_total_cents'),
                  currentLabel: formatFigure('money', group.current.expense_total_cents),
                  previousLabel: formatFigure('money', group.previous.expense_total_cents),
                })),
              ),
            ]}
            chart={search.chart}
            path="/reports/groups"
            query={reportQuery(period, filters)}
          />
          {loaded.report.groups.length === 0 ? (
            <p className="text-muted">{t('No groups.')}</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full min-w-[40rem] border-collapse text-left">
                <thead>
                  <tr className="border-b border-line">
                    <th className="py-2 pr-3 font-medium">{t('Group')}</th>
                    {summaryFigureRows.map((row) => (
                      <th key={row.key} className="py-2 pr-3 font-medium">
                        {t(row.label)}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {loaded.report.groups.map((group) => (
                    <tr key={group.id} className="border-b border-line">
                      <td className="py-2 pr-3">{group.name}</td>
                      {summaryFigureRows.map((row) => (
                        <td key={row.key} className="py-2 pr-3">
                          <Link
                            href={`/reports?${reportQuery(period, { ...filters, group: group.id, open: row.open, chart: filters.chart })}`}
                            className="text-accent underline"
                          >
                            {t(row.label)}: {formatFigure(row.kind, group.current[row.key])}
                          </Link>
                          <span className="text-muted">
                            {' '}
                            · {t('previous')} {formatFigure(row.kind, group.previous[row.key])}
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
        report="groups"
        period={period}
        filters={filters}
        returnTo="/reports/groups"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
