import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import { driverPies } from '@/lib/report-charts';
import {
  claimStatusLabel,
  fineStatusLabel,
  type ClaimStatus,
  type FineStatus,
} from '@/lib/incidents';
import {
  periodFromSearch,
  reportQuery,
  type DriversReport,
  type ReportSearch,
} from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { ReportChart } from '../chart';
import { TripEntries } from '../entries';
import { ReportExportPanel } from '../export-panel';
import { ReportFilters } from '../filters';
import { loadExports, loadLookups, loadReport } from '../load';
import { ReportNav } from '../nav';

export default async function DriverReportsPage({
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
    loadReport<DriversReport>('/reports/drivers', search),
    loadExports(),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Driver reports')} screen="/reports/drivers" />
      <p className="text-muted">
        {t(
          'Trip count and kilometres for each driver. Open a total to see the trips behind it. Each driver also lists fines and incidents.',
        )}
      </p>
      <ReportNav current="/reports/drivers" period={period} filters={filters} />
      <ReportFilters
        action="/reports/drivers"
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
            rows={loaded.report.drivers.flatMap((driver) => [
              {
                label: `${driver.name} trips`,
                current: driver.current.trip_count,
                previous: driver.previous.trip_count,
                currentLabel: String(driver.current.trip_count),
                previousLabel: String(driver.previous.trip_count),
              },
              {
                label: `${driver.name} kilometres`,
                current: driver.current.kilometres,
                previous: driver.previous.kilometres,
                currentLabel: String(driver.current.kilometres),
                previousLabel: String(driver.previous.kilometres),
              },
            ])}
            pies={driverPies(loaded.report.drivers)}
            chart={search.chart}
            path="/reports/drivers"
            query={reportQuery(period, { ...filters, open: search.open })}
          />
          {loaded.report.drivers.length === 0 ? (
            <p className="text-muted">{t('No drivers.')}</p>
          ) : (
            <ul className="grid gap-4">
              {loaded.report.drivers.map((driver) => (
                <li key={driver.id} className="grid gap-2 rounded-control border border-line p-3">
                  <p className="font-medium">{driver.name}</p>
                  <p>
                    <Link
                      href={`/reports/drivers?${reportQuery(period, { ...filters, driver: driver.id, open: 'trips', chart: filters.chart })}`}
                      className="text-accent underline"
                    >
                      {t('Trips')}: {driver.current.trip_count}
                    </Link>
                    {' · '}
                    <Link
                      href={`/reports/drivers?${reportQuery(period, { ...filters, driver: driver.id, open: 'trips', chart: filters.chart })}`}
                      className="text-accent underline"
                    >
                      {t('Kilometres')}: {driver.current.kilometres}
                    </Link>
                    <span className="text-muted">
                      {' '}
                      · {t('previous trips')} {driver.previous.trip_count} ·{' '}
                      {t('previous kilometres')} {driver.previous.kilometres}
                    </span>
                  </p>
                  {search.open === 'trips' && search.driver === driver.id && (
                    <TripEntries trips={driver.entries.trips} lookups={lookups} role={user.role} />
                  )}
                  <h3 className="font-medium">{t('Cancelled trips')}</h3>
                  <TripEntries
                    trips={driver.separate.cancelled_trips}
                    lookups={lookups}
                    role={user.role}
                  />
                  <h3 className="font-medium">{t('Incidents')}</h3>
                  {driver.entries.incidents.length === 0 ? (
                    <p className="text-muted">{t('No incidents.')}</p>
                  ) : (
                    <ul className="grid gap-1 text-sm">
                      {driver.entries.incidents.map((incident) => (
                        <li key={incident.id}>
                          {incident.date} · {incident.place} · {incident.description}
                          {incident.fine_status
                            ? ` · ${t('Fine')} ${t(fineStatusLabel(incident.fine_status as FineStatus))}`
                            : ''}
                          {incident.claim_status
                            ? ` · ${t('Claim')} ${t(claimStatusLabel(incident.claim_status as ClaimStatus))}`
                            : ''}
                        </li>
                      ))}
                    </ul>
                  )}
                  <h3 className="font-medium">{t('Cancelled incidents')}</h3>
                  {driver.separate.cancelled_incidents.length === 0 ? (
                    <p className="text-muted">{t('No cancelled incidents.')}</p>
                  ) : (
                    <ul className="grid gap-1 text-sm">
                      {driver.separate.cancelled_incidents.map((incident) => (
                        <li key={incident.id}>
                          {incident.date} · {incident.place} · {incident.description}
                        </li>
                      ))}
                    </ul>
                  )}
                </li>
              ))}
            </ul>
          )}
        </>
      )}
      <ReportExportPanel
        report="drivers"
        period={period}
        filters={filters}
        returnTo="/reports/drivers"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
