import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { ApiError } from '@fleet/api-client';
import { staffApi } from '@/lib/api';
import type { Invoice } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { OpenFileButton } from '../../vehicles/open-file-button';
import { ScreenHeading } from '../../../screen-heading';

export default async function InvoicePage({ params }: { params: Promise<{ id: string }> }) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/invoices')) notFound();

  const { id } = await params;
  const api = await staffApi();
  let invoice: Invoice;
  try {
    ({ invoice } = await api<{ invoice: Invoice }>('GET', `/invoices/${id}`));
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) notFound();
    throw error;
  }

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Invoice')} screen="/invoices/{id}" />
      <p>
        {invoice.date} · {invoice.supplier.name} · {invoice.number} · {formatCostLkr(invoice.total)}
      </p>
      {invoice.warnings.includes('duplicate') && <p>{t('Duplicate warning.')}</p>}
      {invoice.cancelled && (
        <p>
          {t('Cancelled.')} {invoice.cancellation_reason}
        </p>
      )}
      <OpenFileButton fileId={invoice.file.id} />
      <ul className="grid gap-2">
        {invoice.lines.map((line) => (
          <li key={line.id}>
            {line.vehicle.registration_number} · {line.category.name} · {line.description} ·{' '}
            {formatCostLkr(line.amount)}
            {line.needs_review ? ` · ${t('Needs review')}` : ''}
            {line.needs_second_review ? ` · ${t('Needs second review')}` : ''}
            {line.reviewed && !line.needs_second_review ? ` · ${t('Reviewed')}` : ''}
          </li>
        ))}
      </ul>
      <p>
        <Link href="/invoices" className="text-accent underline">
          {t('Back to invoices')}
        </Link>
      </p>
    </main>
  );
}
