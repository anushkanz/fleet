import Link from 'next/link';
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

export function SummaryReportView({
  report,
  lookups,
  role,
  path,
  period,
  filters,
  open,
}: {
  report: SummaryReport;
  lookups: ReportLookups;
  role: StaffRole;
  path: string;
  period: ReportPeriod;
  filters: { vehicle?: string; group?: string; driver?: string };
  open?: string;
}) {
  const href = (nextOpen: string) =>
    `${path}?${reportQuery(period, { ...filters, open: nextOpen })}`;
  const withInvoice = report.entries.expenses.filter((expense) => !expense.invoice_missing);
  const withoutInvoice = report.entries.expenses.filter((expense) => expense.invoice_missing);

  return (
    <>
      <ReportChart
        title="This period compared with the previous period"
        rows={summaryFigureRows
          .filter((row) => row.chart)
          .map((row) => ({
            label: row.label,
            current: chartValue(report.current, row.key),
            previous: chartValue(report.previous, row.key),
            currentLabel: formatFigure(row.kind, report.current[row.key]),
            previousLabel: formatFigure(row.kind, report.previous[row.key]),
          }))}
      />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">Figures</h2>
        <p className="text-muted">
          This period {report.period.from} to {report.period.to}. Previous period{' '}
          {report.previous_period.from} to {report.previous_period.to}.
        </p>
        <div className="overflow-x-auto">
          <table className="w-full min-w-[32rem] border-collapse text-left">
            <thead>
              <tr className="border-b border-line">
                <th className="py-2 pr-3 font-medium">Figure</th>
                <th className="py-2 pr-3 font-medium">This period</th>
                <th className="py-2 font-medium">Previous period</th>
              </tr>
            </thead>
            <tbody>
              {summaryFigureRows.map((row) => (
                <tr key={row.key} className="border-b border-line">
                  <td className="py-2 pr-3">{row.label}</td>
                  <td className="py-2 pr-3">
                    <Link href={href(row.open)} className="text-accent underline">
                      {row.label}: {formatFigure(row.kind, report.current[row.key])}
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
          <h2 className="text-lg font-medium">Trips behind the total</h2>
          <TripEntries trips={report.entries.trips} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'fuel' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">Fuel fills behind the total</h2>
          <FuelEntries fills={report.entries.fuel} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'expenses' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">Expenses behind the total</h2>
          <ExpenseEntries expenses={report.entries.expenses} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'with_invoice' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">Expenses with invoice</h2>
          <ExpenseEntries expenses={withInvoice} lookups={lookups} role={role} />
        </section>
      )}
      {open === 'without_invoice' && (
        <section className="grid gap-3">
          <h2 className="text-lg font-medium">Expenses without invoice</h2>
          <ExpenseEntries expenses={withoutInvoice} lookups={lookups} role={role} />
        </section>
      )}
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">Missing invoices</h2>
        <ExpenseEntries expenses={report.missing_invoices} lookups={lookups} role={role} />
      </section>
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">Cancelled and unreviewed</h2>
        <h3 className="font-medium">Cancelled trips</h3>
        <TripEntries trips={report.separate.cancelled_trips} lookups={lookups} role={role} />
        <h3 className="font-medium">Cancelled fuel fills</h3>
        <FuelEntries fills={report.separate.cancelled_fuel} lookups={lookups} role={role} />
        <h3 className="font-medium">Cancelled expenses</h3>
        <ExpenseEntries
          expenses={report.separate.cancelled_expenses}
          lookups={lookups}
          role={role}
        />
        <h3 className="font-medium">Unreviewed expenses</h3>
        <ExpenseEntries
          expenses={report.separate.unreviewed_expenses}
          lookups={lookups}
          role={role}
        />
      </section>
    </>
  );
}
