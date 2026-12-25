import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { summaryInvoicePie } from '@/lib/report-charts';
import {
  chartValue,
  formatFigure,
  reportQuery,
  summaryFigureRows,
  type ReportLookups,
  type ReportPeriod,
  type SummaryReport,
} from '@/lib/reports';
import type { StaffRole } from '@/lib/roles';
import { ReportChart } from './chart';
import { ExpenseEntries, FuelEntries, TripEntries } from './entries';

export async function SummaryReportView({
  report,
  lookups,
  role,
  path,
  period,
  filters,
  open,
  chart,
}: {
  report: SummaryReport;
  lookups: ReportLookups;
  role: StaffRole;
  path: string;
  period: ReportPeriod;
  filters: { vehicle?: string; group?: string; driver?: string; chart?: string };
  open?: string;
  chart?: string;
}) {
  const t = await getTranslator();
  const href = (nextOpen: string) =>
    `${path}?${reportQuery(period, { ...filters, open: nextOpen, chart })}`;
  const withInvoice = report.entries.expenses.filter((expense) => !expense.invoice_missing);
  const withoutInvoice = report.entries.expenses.filter((expense) => expense.invoice_missing);

  return (
    <>
      <ReportChart
        title={t('This period compared with the previous period')}
        rows={summaryFigureRows
          .filter((row) => row.chart)
          .map((row) => ({
            label: row.label,
            current: chartValue(report.current, row.key),
            previous: chartValue(report.previous, row.key),
            currentLabel: formatFigure(row.kind, report.current[row.key]),
            previousLabel: formatFigure(row.kind, report.previous[row.key]),
          }))}
        pies={[summaryInvoicePie(report.current)]}
        chart={chart}
        path={path}
        query={reportQuery(period, { ...filters, open })}
      />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Figures')}</h2>
        <p className="text-muted">
          {t('This period')} {report.period.from} {t('to')} {report.period.to}.{' '}
          {t('Previous period')} {report.previous_period.from} {t('to')} {report.previous_period.to}
          .
        </p>
        <div className="overflow-x-auto">
          <table className="w-full min-w-[32rem] border-collapse text-left">
            <thead>
              <tr className="border-b border-line">
                <th className="py-2 pr-3 font-medium">{t('Figure')}</th>
                <th className="py-2 pr-3 font-medium">{t('This period')}</th>
                <th className="py-2 font-medium">{t('Previous period')}</th>
              </tr>
            </thead>
            <tbody>
              {summaryFigureRows.map((row) => (
                <tr key={row.key} className="border-b border-line">
                  <td className="py-2 pr-3">{t(row.label)}</td>
                  <td className="py-2 pr-3">
                    <Link href={href(row.open)} className="text-accent underline">
                      {t(row.label)}: {formatFigure(row.kind, report.current[row.key])}
                    </Link>
                  </td>
                  <td className="py-2">{formatFigure(row.kind, report.previous[row.key])}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
      {open === 'trips' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">{t('Trips behind the total')}</h2>
          <TripEntries trips={report.entries.trips} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'fuel' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">{t('Fuel fills behind the total')}</h2>
          <FuelEntries fills={report.entries.fuel} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'expenses' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">{t('Expenses behind the total')}</h2>
          <ExpenseEntries expenses={report.entries.expenses} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'with_invoice' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">{t('Expenses with invoice')}</h2>
          <ExpenseEntries expenses={withInvoice} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'without_invoice' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">{t('Expenses without invoice')}</h2>
          <ExpenseEntries expenses={withoutInvoice} lookups={lookups} role={role} />
        </section>
      )}
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Missing invoices')}</h2>
        <ExpenseEntries expenses={report.missing_invoices} lookups={lookups} role={role} />
      </section>
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Cancelled and unreviewed')}</h2>
        <h3 className="font-medium">{t('Cancelled trips')}</h3>
        <TripEntries trips={report.separate.cancelled_trips} lookups={lookups} role={role} />
        <h3 className="font-medium">{t('Cancelled fuel fills')}</h3>
        <FuelEntries fills={report.separate.cancelled_fuel} lookups={lookups} role={role} />
        <h3 className="font-medium">{t('Cancelled expenses')}</h3>
        <ExpenseEntries
          expenses={report.separate.cancelled_expenses}
          lookups={lookups}
          role={role}
        />
        <h3 className="font-medium">{t('Unreviewed expenses')}</h3>
        <ExpenseEntries
          expenses={report.separate.unreviewed_expenses}
          lookups={lookups}
          role={role}
        />
      </section>
    </>
  );
}
