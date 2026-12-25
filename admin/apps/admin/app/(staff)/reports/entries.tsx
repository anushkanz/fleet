import Link from 'next/link';
import { canOpen } from '@/lib/menu';
import {
  lookupName,
  type ExpenseEntry,
  type FuelEntry,
  type ReportLookups,
  type TripEntry,
} from '@/lib/reports';
import { formatCostLkr } from '@/lib/fuel';
import type { StaffRole } from '@/lib/roles';

export function TripEntries({
  trips,
  lookups,
  role,
}: {
  trips: TripEntry[];
  lookups: ReportLookups;
  role: StaffRole;
}) {
  if (trips.length === 0) return <p className="text-muted">No trips.</p>;

  return (
    <ul className="grid gap-2">
      {trips.map((trip) => (
        <li key={trip.id}>
          {trip.date} · {lookupName(lookups, 'vehicle', trip.vehicle)} ·{' '}
          {lookupName(lookups, 'driver', trip.driver)} · {trip.kilometres} km
          {trip.cancelled ? ' · Cancelled' : ''}
          {canOpen(role, '/trips') && (
            <>
              {' · '}
              <Link href={`/trips/${trip.id}`} className="text-accent underline">
                Open trip
              </Link>
            </>
          )}
        </li>
      ))}
    </ul>
  );
}

export function FuelEntries({
  fills,
  lookups,
  role,
}: {
  fills: FuelEntry[];
  lookups: ReportLookups;
  role: StaffRole;
}) {
  if (fills.length === 0) return <p className="text-muted">No fuel fills.</p>;

  return (
    <ul className="grid gap-2">
      {fills.map((fill) => (
        <li key={fill.id}>
          {fill.date} · {lookupName(lookups, 'vehicle', fill.vehicle)} · {fill.litres} L · fill{' '}
          {formatCostLkr(fill.fill_cost_cents)} LKR
          {fill.price_per_litre_cents !== null
            ? ` · ${formatCostLkr(fill.price_per_litre_cents)} LKR per litre`
            : ''}
          {fill.expense_amount_cents !== null
            ? ` · expense ${formatCostLkr(fill.expense_amount_cents)} LKR`
            : ''}
          {fill.cancelled ? ' · Cancelled' : ''}
          {canOpen(role, '/fuel') && (
            <>
              {' · '}
              <Link href="/fuel" className="text-accent underline">
                Open fuel
              </Link>
            </>
          )}
          {fill.expense_id && canOpen(role, '/expenses') && (
            <>
              {' · '}
              <Link href={`/expenses/${fill.expense_id}`} className="text-accent underline">
                Open expense
              </Link>
            </>
          )}
        </li>
      ))}
    </ul>
  );
}

export function ExpenseEntries({
  expenses,
  lookups,
  role,
}: {
  expenses: ExpenseEntry[];
  lookups: ReportLookups;
  role: StaffRole;
}) {
  if (expenses.length === 0) return <p className="text-muted">No expenses.</p>;

  return (
    <ul className="grid gap-2">
      {expenses.map((expense) => (
        <li key={expense.id}>
          {expense.date} · {lookupName(lookups, 'vehicle', expense.vehicle)} · {expense.category} ·{' '}
          {formatCostLkr(expense.amount_cents)} LKR
          {expense.invoice_missing ? ' · Invoice missing' : ''}
          {expense.cancelled ? ' · Cancelled' : ''}
          {!expense.reviewed && !expense.cancelled ? ' · Unreviewed' : ''}
          {canOpen(role, '/expenses') && (
            <>
              {' · '}
              <Link href={`/expenses/${expense.id}`} className="text-accent underline">
                Open expense
              </Link>
            </>
          )}
          {expense.invoice && canOpen(role, '/invoices') && (
            <>
              {' · '}
              <Link href={`/invoices/${expense.invoice}`} className="text-accent underline">
                Open invoice
              </Link>
            </>
          )}
        </li>
      ))}
    </ul>
  );
}
