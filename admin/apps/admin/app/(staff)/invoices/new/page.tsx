import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../../screen-heading';
import { InvoiceForm } from '../invoice-form';

export default async function NewInvoicePage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/invoices')) notFound();
  if (user.role === 'senior_manager') notFound();

  const api = await staffApi();
  const [{ vehicles }, { items: categories }, { items: suppliers }] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ items: ListItem[] }>('GET', '/lists/expense-categories'),
    api<{ items: ListItem[] }>('GET', '/lists/suppliers'),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Enter invoice')} screen="/invoices/new" />
      {categories.length === 0 || suppliers.length === 0 ? (
        <Notice look="warning">
          {t('An administrator needs to add expense categories and suppliers first.')}
        </Notice>
      ) : (
        <InvoiceForm
          vehicles={vehicles}
          categories={categories}
          suppliers={suppliers}
          today={colomboToday()}
        />
      )}
      <p>
        <Link href="/invoices" className="text-accent underline">
          {t('Back to invoices')}
        </Link>
      </p>
    </main>
  );
}
