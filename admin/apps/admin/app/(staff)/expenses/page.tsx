import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { expensesPath, missingInvoices, type Expense } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';
import { colomboToday } from '@/lib/jobs';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { ExpenseForm } from './expense-form';
import { MissingInvoiceForm } from './missing-invoice-form';

export default async function ExpensesPage({
  searchParams,
}: {
  searchParams: Promise<{ done?: string; same_person?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/expenses')) notFound();

  const { done, same_person: samePersonParam } = await searchParams;
  const samePerson = samePersonParam === '1';
  const api = await staffApi();
  const [{ vehicles }, { items: categories }, { items: suppliers }, { expenses }] =
    await Promise.all([
      api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
      api<{ items: ListItem[] }>('GET', '/lists/expense-categories'),
      api<{ items: ListItem[] }>('GET', '/lists/suppliers'),
      api<{ expenses: Expense[] }>('GET', expensesPath(samePerson)),
    ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Expenses')} screen="/expenses" />
      <p className="text-muted">
        {t(
          'Enter an expense. If there is no invoice yet, it is saved as Invoice missing. Add the invoice when you have it.',
        )}
      </p>
      {done === 'expense' && <Notice look="success">{t('Expense saved.')}</Notice>}
      {done === 'invoice' && <Notice look="success">{t('Invoice saved.')}</Notice>}
      {categories.length === 0 || suppliers.length === 0 ? (
        <Notice look="warning">
          {t('An administrator needs to add expense categories and suppliers first.')}
        </Notice>
      ) : (
        <ExpenseForm
          vehicles={vehicles}
          categories={categories}
          suppliers={suppliers}
          today={colomboToday()}
        />
      )}
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Missing invoices')}</h2>
        <MissingInvoiceForm expenses={missingInvoices(expenses)} today={colomboToday()} />
      </section>
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Saved expenses')}</h2>
        <p>
          {samePerson ? (
            <Link href="/expenses" className="text-accent underline">
              {t('Show all expenses')}
            </Link>
          ) : (
            <Link href="/expenses?same_person=1" className="text-accent underline">
              {t('Entered and reviewed by the same person')}
            </Link>
          )}
        </p>
        {expenses.length === 0 ? (
          <p className="text-muted">
            {samePerson ? t('No matching expenses.') : t('No expenses yet.')}
          </p>
        ) : (
          <ul className="grid gap-2">
            {expenses.map((expense) => (
              <li key={expense.id}>
                <Link href={`/expenses/${expense.id}`} className="text-accent underline">
                  {expense.date} · {expense.vehicle.registration_number} · {expense.description} ·{' '}
                  {formatCostLkr(expense.amount)}
                </Link>
                {expense.invoice_missing ? ` · ${t('Invoice missing')}` : ''}
                {expense.needs_review ? ` · ${t('Needs review')}` : ''}
                {expense.needs_second_review ? ` · ${t('Needs second review')}` : ''}
                {expense.cancelled ? ` · ${t('Cancelled')}` : ''}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
