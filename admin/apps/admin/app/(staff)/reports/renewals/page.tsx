import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import { periodFromSearch, type RenewalsReport, type ReportSearch } from '@/lib/reports';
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
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/reports')) notFound();

  const search = await searchParams;
  const period = periodFromSearch(search);
  const filters = {
    vehicle: search.vehicle,
    group: search.group,
    driver: search.driver,
  };
  const [lookups, loaded, exports] = await Promise.all([
    loadLookups(),
    loadReport<RenewalsReport>('/reports/renewals', search),
    loadExports(),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title="Renewals due" screen="/reports/renewals" />
      <p className="text-muted">
        Current documents due in 30, 14 or 7 days. Dates are Asia/Colombo. The list is as of today,
        not the chosen period.
      </p>
      <ReportNav current="/reports/renewals" period={period} filters={filters} />
      <ReportFilters
        action="/reports/renewals"
        period={period}
        lookups={lookups}
        vehicle={search.vehicle}
        group={search.group}
        driver={search.driver}
      />
      {'error' in loaded ? (
        <Notice look="danger">{loaded.error}</Notice>
      ) : (
        <>
          <p className="text-sm text-muted">As of {loaded.report.as_of}.</p>
          <ReportChart
            title="Documents due"
            rows={[
              {
                label: 'Due in 7 days',
                current: loaded.report.current.expiring_7,
                previous: 0,
                currentLabel: String(loaded.report.current.expiring_7),
                previousLabel: '0',
              },
              {
                label: 'Due in 14 days',
                current: loaded.report.current.expiring_14,
                previous: 0,
                currentLabel: String(loaded.report.current.expiring_14),
                previousLabel: '0',
              },
              {
                label: 'Due in 30 days',
                current: loaded.report.current.expiring_30,
                previous: 0,
                currentLabel: String(loaded.report.current.expiring_30),
                previousLabel: '0',
              },
            ]}
          />
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">Documents</h2>
            {loaded.report.documents.length === 0 ? (
              <p className="text-muted">No renewals due.</p>
            ) : (
              <ul className="grid gap-2">
                {loaded.report.documents.map((document) => (
                  <li key={document.id}>
                    {document.registration_number} · {document.type} · {document.number} · expires{' '}
                    {document.expires_on}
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
