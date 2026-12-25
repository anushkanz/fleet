import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import type { Expense } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { OpenFileButton } from '../../vehicles/open-file-button';
import { ScreenHeading } from '../../../screen-heading';
import { ReviewExpenseForm } from '../review-form';

const doneMessages: Record<string, string> = {
  reviewed: 'Expense reviewed.',
};

export default async function ExpensePage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/expenses')) notFound();

  const { id } = await params;
  const { done } = await searchParams;
  const api = await staffApi();
  let expense: Expense;
  try {
    ({ expense } = await api<{ expense: Expense }>('GET', `/expenses/${id}`));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading
        title={`${expense.date} · ${expense.vehicle.registration_number}`}
        screen="/expenses/{id}"
      />
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      {expense.needs_review && <Notice look="warning">{t('This expense needs review.')}</Notice>}
      {expense.needs_second_review && (
        <Notice look="warning">{t('This expense needs a second review.')}</Notice>
      )}
      <div className="grid gap-6 md:grid-cols-2">
        <dl className="grid gap-2 text-sm">
          <div>
            <dt className="text-muted">{t('Description')}</dt>
            <dd>{expense.description}</dd>
          </div>
          <div>
            <dt className="text-muted">{t('Category')}</dt>
            <dd>{expense.category.name}</dd>
          </div>
          <div>
            <dt className="text-muted">{t('Supplier')}</dt>
            <dd>{expense.supplier.name}</dd>
          </div>
          <div>
            <dt className="text-muted">{t('Amount')}</dt>
            <dd>{formatCostLkr(expense.amount)}</dd>
          </div>
          <div>
            <dt className="text-muted">{t('Entered by')}</dt>
            <dd>{expense.entered_by?.name ?? t('Unknown')}</dd>
          </div>
          <div>
            <dt className="text-muted">{t('Reviewed by')}</dt>
            <dd>{expense.reviewed_by?.name ?? t('Not yet')}</dd>
          </div>
          {expense.second_reviewed_by && (
            <div>
              <dt className="text-muted">{t('Second review')}</dt>
              <dd>{expense.second_reviewed_by.name}</dd>
            </div>
          )}
        </dl>
        <section className="grid gap-2 text-sm">
          <h2 className="text-lg font-medium">{t('Invoice')}</h2>
          {expense.invoice_missing || !expense.invoice ? (
            <p>{t('Invoice missing.')}</p>
          ) : (
            <>
              <p>{expense.invoice.number}</p>
              {expense.invoice.file ? (
                <>
                  <p>{expense.invoice.file.original_name}</p>
                  <OpenFileButton fileId={expense.invoice.file.id} />
                </>
              ) : (
                <p>{t('The invoice file is not on this expense.')}</p>
              )}
            </>
          )}
        </section>
      </div>
      {expense.cancelled ? (
        <Notice look="warning">
          {t('This expense is cancelled')}
          {expense.cancellation_reason ? `: ${expense.cancellation_reason}` : '.'}
        </Notice>
      ) : (
        user.role === 'transport_manager' &&
        (expense.needs_review || expense.needs_second_review) && (
          <ReviewExpenseForm id={expense.id} second={Boolean(expense.needs_second_review)} />
        )
      )}
      <p>
        <Link href="/expenses" className="text-accent underline">
          {t('Back to expenses')}
        </Link>
      </p>
    </main>
  );
}
