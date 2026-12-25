import { expect, it } from 'vitest';
import {
  chartTypeFromSearch,
  driverPies,
  expenseCategoryPie,
  pieRowsFromComparison,
  pieSlices,
  summaryInvoicePie,
  vehicleExpensePie,
} from './report-charts';
import type { CategoryTotals, DriverReportRow, SummaryFigures } from './reports';

it('defaults an unknown chart type to bar and hides pie when it is not allowed', () => {
  expect(chartTypeFromSearch(undefined)).toBe('bar');
  expect(chartTypeFromSearch('column')).toBe('column');
  expect(chartTypeFromSearch('pie')).toBe('pie');
  expect(chartTypeFromSearch('pie', false)).toBe('bar');
  expect(chartTypeFromSearch('line')).toBe('bar');
});

it('shares a pie by the positive rows and leaves zero rows out', () => {
  expect(
    pieSlices([
      { label: 'With invoice', value: 100, valueLabel: '1.00' },
      { label: 'Without invoice', value: 300, valueLabel: '3.00' },
      { label: 'None', value: 0, valueLabel: '0.00' },
    ]),
  ).toEqual([
    { label: 'With invoice', value: 100, valueLabel: '1.00', share: 0.25 },
    { label: 'Without invoice', value: 300, valueLabel: '3.00', share: 0.75 },
  ]);
  expect(pieSlices([{ label: 'None', value: 0, valueLabel: '0' }])).toEqual([]);
});

it('keeps a fleet pie on invoice money and a vehicle pie on expense totals', () => {
  const figures = {
    trip_count: 1,
    kilometres: 40,
    fuel_litres_hundredths: 4050,
    fuel_litres: '40.50',
    fuel_fill_cost_cents: 125050,
    fuel_expense_cents: 125050,
    fuel_price_per_litre_cents: 3088,
    expense_with_invoice_cents: 100000,
    expense_without_invoice_cents: 375050,
    expense_invoice_difference_cents: -275050,
    expense_total_cents: 475050,
  } satisfies SummaryFigures;

  expect(summaryInvoicePie(figures).rows.map((row) => row.label)).toEqual([
    'Expenses with invoice LKR',
    'Expenses without invoice LKR',
  ]);
  expect(
    vehicleExpensePie([
      {
        label: 'WP CAB-1234',
        current: 475050,
        previous: 0,
        currentLabel: '4750.50',
        previousLabel: '0.00',
      },
    ]).rows,
  ).toEqual([{ label: 'WP CAB-1234', value: 475050, valueLabel: '4750.50' }]);
});

it('splits driver pies by trips and kilometres and charts expenses by category', () => {
  const drivers = [
    {
      id: 'drv',
      name: 'Nimal Perera',
      current: { trip_count: 1, kilometres: 40 },
      previous: { trip_count: 0, kilometres: 0 },
      entries: { trips: [], incidents: [] },
      separate: { cancelled_trips: [], cancelled_incidents: [] },
    },
  ] satisfies DriverReportRow[];
  const categories = [
    {
      id: 'park',
      name: 'Parking',
      expense_with_invoice_cents: 100000,
      expense_without_invoice_cents: 250000,
      expense_invoice_difference_cents: -150000,
      expense_total_cents: 350000,
    },
  ] satisfies CategoryTotals[];

  const pies = driverPies(drivers);
  expect(pies.map((pie) => pie.title)).toEqual(['Trips', 'Kilometres']);
  expect(pies[0]?.rows).toEqual([{ label: 'Nimal Perera', value: 1, valueLabel: '1' }]);
  expect(pies[1]?.rows).toEqual([{ label: 'Nimal Perera', value: 40, valueLabel: '40' }]);
  expect(expenseCategoryPie(categories).rows).toEqual([
    { label: 'Parking', value: 350000, valueLabel: '3500.00' },
  ]);
  expect(
    pieRowsFromComparison([
      {
        label: 'Used days',
        current: 2,
        previous: 0,
        currentLabel: '2',
        previousLabel: '0',
      },
    ]),
  ).toEqual([{ label: 'Used days', value: 2, valueLabel: '2' }]);
});
