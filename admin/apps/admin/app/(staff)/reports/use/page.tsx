import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import { comparisonPie } from '@/lib/report-charts';
import { periodFromSearch, reportQuery, type ReportSearch, type UseReport } from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { ReportChart } from '../chart';
import { ReportExportPanel } from '../export-panel';
import { ReportFilters } from '../filters';
import { loadExports, loadLookups, loadReport } from '../load';
import { ReportNav } from '../nav';

export default async function VehicleUseReportsPage({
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
    loadReport<UseReport>('/reports/use', search),
    loadExports(),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Vehicle use report')} screen="/reports/use" />
      <p className="text-muted">
        {t(
          'A used day has a trip or a job. An idle day has neither. Under repair is counted from the repair start date to the close date.',
        )}
      </p>
      <ReportNav current="/reports/use" period={period} filters={filters} />
      <ReportFilters
        action="/reports/use"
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
                label: t('Used days'),
                current: loaded.report.current.used_days,
                previous: loaded.report.previous.used_days,
                currentLabel: String(loaded.report.current.used_days),
                previousLabel: String(loaded.report.previous.used_days),
              },
              {
                label: t('Idle days'),
                current: loaded.report.current.idle_days,
                previous: loaded.report.previous.idle_days,
                currentLabel: String(loaded.report.current.idle_days),
                previousLabel: String(loaded.report.previous.idle_days),
              },
              {
                label: t('Under repair days'),
                current: loaded.report.current.under_repair_days,
                previous: loaded.report.previous.under_repair_days,
                currentLabel: String(loaded.report.current.under_repair_days),
                previousLabel: String(loaded.report.previous.under_repair_days),
              },
            ]}
            pies={[
              comparisonPie(t('This period'), [
                {
                  label: t('Used days'),
                  current: loaded.report.current.used_days,
                  previous: loaded.report.previous.used_days,
                  currentLabel: String(loaded.report.current.used_days),
                  previousLabel: String(loaded.report.previous.used_days),
                },
                {
                  label: t('Idle days'),
                  current: loaded.report.current.idle_days,
                  previous: loaded.report.previous.idle_days,
                  currentLabel: String(loaded.report.current.idle_days),
                  previousLabel: String(loaded.report.previous.idle_days),
                },
                {
                  label: t('Under repair days'),
                  current: loaded.report.current.under_repair_days,
                  previous: loaded.report.previous.under_repair_days,
                  currentLabel: String(loaded.report.current.under_repair_days),
                  previousLabel: String(loaded.report.previous.under_repair_days),
                },
              ]),
            ]}
            chart={search.chart}
            path="/reports/use"
            query={reportQuery(period, filters)}
          />
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Vehicles')}</h2>
            {loaded.report.vehicles.length === 0 ? (
              <p className="text-muted">{t('No vehicles.')}</p>
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full min-w-[32rem] border-collapse text-left">
                  <thead>
                    <tr className="border-b border-line">
                      <th className="py-2 pr-3 font-medium">{t('Vehicle')}</th>
                      <th className="py-2 pr-3 font-medium">{t('Used days')}</th>
                      <th className="py-2 pr-3 font-medium">{t('Idle days')}</th>
                      <th className="py-2 font-medium">{t('Under repair days')}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {loaded.report.vehicles.map((vehicle) => (
                      <tr key={vehicle.id} className="border-b border-line">
                        <td className="py-2 pr-3">{vehicle.registration_number}</td>
                        <td className="py-2 pr-3">{vehicle.used_days}</td>
                        <td className="py-2 pr-3">{vehicle.idle_days}</td>
                        <td className="py-2">{vehicle.under_repair_days}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>
        </>
      )}
      <ReportExportPanel
        report="use"
        period={period}
        filters={filters}
        returnTo="/reports/use"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
