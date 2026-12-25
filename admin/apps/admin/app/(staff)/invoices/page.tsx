import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import type { Invoice } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../screen-heading';

export default async function InvoicesPage({
  searchParams,
}: {
  searchParams: Promise<{ done?: string; same_person?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/invoices')) notFound();

  const { done, same_person: samePersonParam } = await searchParams;
  const samePerson = samePersonParam === '1';
  const api = await staffApi();
  const { invoices } = await api<{ invoices: Invoice[] }>(
    'GET',
    samePerson ? '/invoices?same_person=1' : '/invoices',
  );
  const canEnter = user.role === 'clerk';

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Invoices')} screen="/invoices" />
      <p className="text-muted">
        {t('One invoice can cover several lines and vehicles. Lines add up to the total.')}
      </p>
      {done === 'invoice' && <Notice look="success">{t('Invoice saved.')}</Notice>}
      {canEnter && (
        <p>
          <Link href="/invoices/new" className="text-accent underline">
            {t('Enter invoice')}
          </Link>
        </p>
      )}
      <p>
        {samePerson ? (
          <Link href="/invoices" className="text-accent underline">
            {t('Show all invoices')}
          </Link>
        ) : (
          <Link href="/invoices?same_person=1" className="text-accent underline">
            {t('Entered and reviewed by the same person')}
          </Link>
        )}
      </p>
      {invoices.length === 0 ? (
        <p className="text-muted">
          {samePerson ? t('No matching invoices.') : t('No invoices yet.')}
        </p>
      ) : (
        <ul className="grid gap-2">
          {invoices.map((invoice) => (
            <li key={invoice.id}>
              <Link href={`/invoices/${invoice.id}`} className="text-accent underline">
                {invoice.date} · {invoice.supplier.name} · {invoice.number} ·{' '}
                {formatCostLkr(invoice.total)}
              </Link>
              {invoice.warnings.includes('duplicate') ? ` · ${t('Duplicate warning')}` : ''}
              {invoice.cancelled ? ` · ${t('Cancelled')}` : ''}
            </li>
          ))}
        </ul>
      )}
    </main>
  );
}
