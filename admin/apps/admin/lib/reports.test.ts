import { expect, it } from 'vitest';
import {
  apiReportPath,
  chartValue,
  defaultPeriod,
  formatFigure,
  periodFromSearch,
  reportQuery,
  type SummaryFigures,
} from './reports';

it('defaults a report period to the current Asia/Colombo month', () => {
  expect(defaultPeriod('2026-12-25')).toEqual({ from: '2026-12-01', to: '2026-12-25' });
});

it('keeps a valid from and to from the query', () => {
  expect(periodFromSearch({ from: '2026-12-10', to: '2026-12-16' }, '2026-12-25')).toEqual({
    from: '2026-12-10',
    to: '2026-12-16',
  });
  expect(periodFromSearch({ from: 'nope' }, '2026-12-25')).toEqual({
    from: '2026-12-01',
    to: '2026-12-25',
  });
});

it('builds the report query from the period and filters', () => {
  expect(
    reportQuery(
      { from: '2026-12-10', to: '2026-12-16' },
      { vehicle: 'veh', group: 'grp', driver: 'drv', open: 'trips' },
    ),
  ).toBe('from=2026-12-10&to=2026-12-16&vehicle=veh&group=grp&driver=drv&open=trips');
  expect(apiReportPath('/reports/fleet', { from: '2026-12-10', to: '2026-12-16' })).toBe(
    '/reports/fleet?from=2026-12-10&to=2026-12-16',
  );
  expect(
    reportQuery(
      { from: '2026-12-10', to: '2026-12-16' },
      { vehicle: 'veh', group: 'grp', driver: 'drv', open: 'trips', chart: 'pie' },
    ),
  ).toBe('from=2026-12-10&to=2026-12-16&vehicle=veh&group=grp&driver=drv&open=trips&chart=pie');
  expect(reportQuery({ from: '2026-12-10', to: '2026-12-16' }, { chart: 'bar' })).toBe(
    'from=2026-12-10&to=2026-12-16',
  );
  expect(
    apiReportPath('/reports/fleet', { from: '2026-12-10', to: '2026-12-16' }, { vehicle: 'veh' }),
  ).toBe('/reports/fleet?from=2026-12-10&to=2026-12-16&vehicle=veh');
});

it('shows money in LKR and leaves an empty price per litre blank', () => {
  expect(formatFigure('money', 125050)).toBe('1250.50');
  expect(formatFigure('money', null)).toBe('');
  expect(formatFigure('litres', '40.50')).toBe('40.50');
});

it('uses hundredths of a litre for the fuel litres chart', () => {
  const figures = {
    trip_count: 1,
    kilometres: 40,
    fuel_litres_hundredths: 4050,
    fuel_litres: '40.50',
    fuel_fill_cost_cents: 125050,
    fuel_expense_cents: 125050,
    fuel_price_per_litre_cents: 3088,
    expense_with_invoice_cents: 0,
    expense_without_invoice_cents: 125050,
    expense_invoice_difference_cents: -125050,
    expense_total_cents: 125050,
  } satisfies SummaryFigures;

  expect(chartValue(figures, 'fuel_litres')).toBe(4050);
  expect(chartValue(figures, 'trip_count')).toBe(1);
});
