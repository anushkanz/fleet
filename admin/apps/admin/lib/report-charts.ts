import {
  formatFigure,
  type CategoryTotals,
  type DriverReportRow,
  type SummaryFigures,
} from './reports';

export const chartTypes = ['bar', 'column', 'pie'] as const;

export type ChartType = (typeof chartTypes)[number];

export type ComparisonRow = {
  label: string;
  current: number;
  previous: number;
  currentLabel: string;
  previousLabel: string;
};

export type PieInput = {
  label: string;
  value: number;
  valueLabel: string;
};

export type PieSlice = PieInput & { share: number };

export type PieChart = {
  title: string;
  rows: PieInput[];
};

export function keptChart(value?: string): ChartType | undefined {
  if (value === 'column' || value === 'pie') return value;
  return undefined;
}

export function chartTypeFromSearch(value?: string, allowPie = true): ChartType {
  if (value === 'column') return 'column';
  if (value === 'pie' && allowPie) return 'pie';
  return 'bar';
}

export function pieSlices(rows: PieInput[]): PieSlice[] {
  const positive = rows.filter((row) => row.value > 0);
  const total = positive.reduce((sum, row) => sum + row.value, 0);
  if (total === 0) return [];
  return positive.map((row) => ({ ...row, share: row.value / total }));
}

export function pieRowsFromComparison(rows: ComparisonRow[]): PieInput[] {
  return rows.map((row) => ({
    label: row.label,
    value: row.current,
    valueLabel: row.currentLabel,
  }));
}

export function summaryInvoicePie(current: SummaryFigures): PieChart {
  return {
    title: 'Expense total LKR',
    rows: [
      {
        label: 'Expenses with invoice LKR',
        value: current.expense_with_invoice_cents,
        valueLabel: formatFigure('money', current.expense_with_invoice_cents),
      },
      {
        label: 'Expenses without invoice LKR',
        value: current.expense_without_invoice_cents,
        valueLabel: formatFigure('money', current.expense_without_invoice_cents),
      },
    ],
  };
}

export function vehicleExpensePie(rows: ComparisonRow[]): PieChart {
  return { title: 'Expense total LKR', rows: pieRowsFromComparison(rows) };
}

export function driverPies(drivers: DriverReportRow[]): PieChart[] {
  return [
    {
      title: 'Trips',
      rows: drivers.map((driver) => ({
        label: driver.name,
        value: driver.current.trip_count,
        valueLabel: String(driver.current.trip_count),
      })),
    },
    {
      title: 'Kilometres',
      rows: drivers.map((driver) => ({
        label: driver.name,
        value: driver.current.kilometres,
        valueLabel: String(driver.current.kilometres),
      })),
    },
  ];
}

export function expenseCategoryPie(categories: CategoryTotals[]): PieChart {
  return {
    title: 'By category',
    rows: categories.map((category) => ({
      label: category.name,
      value: category.expense_total_cents,
      valueLabel: formatFigure('money', category.expense_total_cents),
    })),
  };
}

export function comparisonPie(title: string, rows: ComparisonRow[]): PieChart {
  return { title, rows: pieRowsFromComparison(rows) };
}
