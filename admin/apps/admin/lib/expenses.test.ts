import { expect, it } from 'vitest';
import { expensesPath, invoicesPath, missingInvoices, type Expense } from './expenses';

const expense = (overrides: Partial<Expense>): Expense => ({
  id: '01JEXP00000000000000000000',
  date: '2026-12-25',
  vehicle: { id: '01JVEH00000000000000000000', registration_number: 'WP CAB 1234' },
  category: { id: '01JCAT00000000000000000000', name: 'Fuel' },
  supplier: { id: '01JSUP00000000000000000000', name: 'City Fuel' },
  description: 'Wash',
  amount: 150000,
  invoice: null,
  invoice_missing: true,
  cancelled: false,
  cancellation_reason: null,
  reviewed: false,
  ...overrides,
});

it('lists expenses that are missing an invoice and are not cancelled', () => {
  const missing = expense({});
  const attached = expense({
    id: '01JEXP00000000000000000001',
    invoice: { id: '01JINV00000000000000000000', number: 'INV-1' },
    invoice_missing: false,
  });
  const cancelled = expense({
    id: '01JEXP00000000000000000002',
    cancelled: true,
    cancellation_reason: 'Entered twice',
  });

  expect(missingInvoices([missing, attached, cancelled])).toEqual([missing]);
});

it('builds the same-person filter paths for expenses and invoices', () => {
  expect(expensesPath(false)).toBe('/expenses');
  expect(expensesPath(true)).toBe('/expenses?same_person=1');
  expect(invoicesPath(false)).toBe('/invoices');
  expect(invoicesPath(true)).toBe('/invoices?same_person=1');
});
