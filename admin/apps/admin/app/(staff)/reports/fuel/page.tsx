import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import {
  periodFromSearch,
  reportQuery,
  type FuelUseReport,
  type ReportSearch,
} from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { ReportChart } from '../chart';
import { ReportExportPanel } from '../export-panel';
import { ReportFilters } from '../filters';
import { loadExports, loadLookups, loadReport } from '../load';
import { ReportNav } from '../nav';

export default async function FuelUseReportsPage({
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
    loadReport<FuelUseReport>('/reports/fuel', search),
    loadExports(),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Fuel use report')} screen="/reports/fuel" />
      <p className="text-muted">
        {t(
          "Unusual fuel use is any drop in km per litre against that vehicle's earlier full-tank fills. A driver filter does not apply, because a fill is not tied to a driver.",
        )}
      </p>
      <ReportNav current="/reports/fuel" period={period} filters={filters} />
      <ReportFilters
        action="/reports/fuel"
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
            rows={[
              {
                label: t('Unusual fills'),
                current: loaded.report.current.unusual_count,
                previous: loaded.report.previous.unusual_count,
                currentLabel: String(loaded.report.current.unusual_count),
                previousLabel: String(loaded.report.previous.unusual_count),
              },
            ]}
            chart={search.chart}
            path="/reports/fuel"
            query={reportQuery(period, filters)}
          />
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Unusual fills')}</h2>
            {loaded.report.fills.length === 0 ? (
              <p className="text-muted">{t('No unusual fuel use.')}</p>
            ) : (
              <ul className="grid gap-2">
                {loaded.report.fills.map((fill) => (
                  <li key={fill.id}>
                    {fill.date} · {fill.registration_number} · {fill.litres} L
                    {fill.km_per_litre ? ` · ${fill.km_per_litre} km/L` : ''}
                  </li>
                ))}
              </ul>
            )}
          </section>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Cancelled fills')}</h2>
            {loaded.report.separate.cancelled_fills.length === 0 ? (
              <p className="text-muted">{t('No cancelled fills.')}</p>
            ) : (
              <ul className="grid gap-2">
                {loaded.report.separate.cancelled_fills.map((fill) => (
                  <li key={fill.id}>
                    {fill.date} · {fill.registration_number} · {fill.litres} L
                  </li>
                ))}
              </ul>
            )}
          </section>
        </>
      )}
      <ReportExportPanel
        report="fuel"
        period={period}
        filters={filters}
        returnTo="/reports/fuel"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
