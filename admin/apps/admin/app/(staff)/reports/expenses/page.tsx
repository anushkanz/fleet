import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { canOpen } from '@/lib/menu';
import {
  expenseFigureRows,
  formatFigure,
  periodFromSearch,
  reportQuery,
  type ExpensesReport,
  type ReportSearch,
} from '@/lib/reports';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../../screen-heading';
import { ReportChart } from '../chart';
import { ExpenseEntries } from '../entries';
import { ReportExportPanel } from '../export-panel';
import { ReportFilters } from '../filters';
import { loadExports, loadLookups, loadReport } from '../load';
import { ReportNav } from '../nav';

export default async function ExpenseReportsPage({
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
    loadReport<ExpensesReport>('/reports/expenses', search),
    loadExports(),
  ]);
  const href = (open: string) => `/reports/expenses?${reportQuery(period, { ...filters, open })}`;

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title="Expense reports" screen="/reports/expenses" />
      <p className="text-muted">
        Expense totals by category, with invoice, without invoice, and the difference. Open a total
        to see the expenses and invoices behind it.
      </p>
      <ReportNav current="/reports/expenses" period={period} filters={filters} />
      <ReportFilters
        action="/reports/expenses"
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
          <ReportChart
            title="This period compared with the previous period"
            rows={[
              ...expenseFigureRows.map((row) => ({
                label: row.label,
                current: loaded.report.current[row.key],
                previous: loaded.report.previous[row.key],
                currentLabel: formatFigure('money', loaded.report.current[row.key]),
                previousLabel: formatFigure('money', loaded.report.previous[row.key]),
              })),
              ...loaded.report.categories.map((category) => {
                const previous = loaded.report.previous_categories.find(
                  (entry) => entry.id === category.id,
                );
                return {
                  label: category.name,
                  current: category.expense_total_cents,
                  previous: previous?.expense_total_cents ?? 0,
                  currentLabel: formatFigure('money', category.expense_total_cents),
                  previousLabel: formatFigure('money', previous?.expense_total_cents ?? 0),
                };
              }),
            ]}
          />
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">Figures</h2>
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
                  {expenseFigureRows.map((row) => (
                    <tr key={row.key} className="border-b border-line">
                      <td className="py-2 pr-3">{row.label}</td>
                      <td className="py-2 pr-3">
                        <Link href={href(row.open)} className="text-accent underline">
                          {row.label}: {formatFigure('money', loaded.report.current[row.key])}
                        </Link>
                      </td>
                      <td className="py-2">
                        {formatFigure('money', loaded.report.previous[row.key])}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">By category</h2>
            {loaded.report.categories.length === 0 ? (
              <p className="text-muted">No expenses.</p>
            ) : (
              <ul className="grid gap-2">
                {loaded.report.categories.map((category) => (
                  <li key={category.id}>
                    <Link href={href('expenses')} className="text-accent underline">
                      {category.name}: {formatFigure('money', category.expense_total_cents)} LKR
                    </Link>
                    {' · with invoice '}
                    {formatFigure('money', category.expense_with_invoice_cents)}
                    {' · without invoice '}
                    {formatFigure('money', category.expense_without_invoice_cents)}
                    {' · difference '}
                    {formatFigure('money', category.expense_invoice_difference_cents)}
                  </li>
                ))}
              </ul>
            )}
          </section>
          {search.open === 'expenses' && (
            <section className="grid gap-3">
              <h2 className="text-lg font-medium">Expenses behind the total</h2>
              <ExpenseEntries
                expenses={loaded.report.entries.expenses}
                lookups={lookups}
                role={user.role}
              />
            </section>
          )}
          {search.open === 'with_invoice' && (
            <section className="grid gap-3">
              <h2 className="text-lg font-medium">Expenses with invoice</h2>
              <ExpenseEntries
                expenses={loaded.report.entries.expenses.filter(
                  (expense) => !expense.invoice_missing,
                )}
                lookups={lookups}
                role={user.role}
              />
            </section>
          )}
          {search.open === 'without_invoice' && (
            <section className="grid gap-3">
              <h2 className="text-lg font-medium">Expenses without invoice</h2>
              <ExpenseEntries
                expenses={loaded.report.entries.expenses.filter(
                  (expense) => expense.invoice_missing,
                )}
                lookups={lookups}
                role={user.role}
              />
            </section>
          )}
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">Missing invoices</h2>
            <ExpenseEntries
              expenses={loaded.report.missing_invoices}
              lookups={lookups}
              role={user.role}
            />
          </section>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">Cancelled and unreviewed</h2>
            <h3 className="font-medium">Cancelled expenses</h3>
            <ExpenseEntries
              expenses={loaded.report.separate.cancelled_expenses}
              lookups={lookups}
              role={user.role}
            />
            <h3 className="font-medium">Unreviewed expenses</h3>
            <ExpenseEntries
              expenses={loaded.report.separate.unreviewed_expenses}
              lookups={lookups}
              role={user.role}
            />
          </section>
        </>
      )}
      <ReportExportPanel
        report="expenses"
        period={period}
        filters={filters}
        returnTo="/reports/expenses"
        exports={exports}
        exported={search.exported}
      />
    </main>
  );
}
