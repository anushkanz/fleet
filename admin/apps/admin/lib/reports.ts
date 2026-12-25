import { formatCostLkr } from './fuel';
import { colomboToday } from './jobs';

export type ReportPeriod = { from: string; to: string };

export type ReportLookups = {
  vehicles: { id: string; registration_number: string; group: { id: string; name: string } }[];
  groups: { id: string; name: string }[];
  drivers: { id: string; name: string }[];
};

export type SummaryFigures = {
  trip_count: number;
  kilometres: number;
  fuel_litres_hundredths: number;
  fuel_litres: string;
  fuel_fill_cost_cents: number;
  fuel_expense_cents: number;
  fuel_price_per_litre_cents: number | null;
  expense_with_invoice_cents: number;
  expense_without_invoice_cents: number;
  expense_invoice_difference_cents: number;
  expense_total_cents: number;
};

export type TripEntry = {
  id: string;
  date: string;
  vehicle: string;
  driver: string;
  kilometres: number;
  cancelled: boolean;
};

export type FuelEntry = {
  id: string;
  date: string;
  vehicle: string;
  litres: string;
  fill_cost_cents: number;
  price_per_litre_cents: number | null;
  expense_id: string | null;
  expense_amount_cents: number | null;
  cancelled: boolean;
};

export type ExpenseEntry = {
  id: string;
  date: string;
  vehicle: string;
  category: string;
  amount_cents: number;
  invoice: string | null;
  invoice_missing: boolean;
  reviewed: boolean;
  cancelled: boolean;
};

export type SeparateEntries = {
  cancelled_trips: TripEntry[];
  cancelled_fuel: FuelEntry[];
  cancelled_expenses: ExpenseEntry[];
  unreviewed_expenses: ExpenseEntry[];
};

export type SummaryReport = {
  period: ReportPeriod;
  previous_period: ReportPeriod;
  filters: { vehicle: string | null; group: string | null; driver: string | null };
  current: SummaryFigures;
  previous: SummaryFigures;
  entries: { trips: TripEntry[]; fuel: FuelEntry[]; expenses: ExpenseEntry[] };
  missing_invoices: ExpenseEntry[];
  separate: SeparateEntries;
  vehicle?: { id: string; registration_number: string };
};

export type VehicleReportRow = {
  id: string;
  registration_number: string;
  group: { id: string; name: string };
  current: SummaryFigures;
  previous: SummaryFigures;
};

export type VehiclesReport = {
  period: ReportPeriod;
  previous_period: ReportPeriod;
  filters: SummaryReport['filters'];
  vehicles: VehicleReportRow[];
};

export type GroupReportRow = {
  id: string;
  name: string;
  current: SummaryFigures;
  previous: SummaryFigures;
};

export type GroupsReport = {
  period: ReportPeriod;
  previous_period: ReportPeriod;
  filters: SummaryReport['filters'];
  groups: GroupReportRow[];
};

export type DriverFigures = { trip_count: number; kilometres: number };

export type IncidentEntry = {
  id: string;
  date: string;
  vehicle: string;
  driver: string;
  place: string;
  description: string;
  fine_status: string | null;
  fine_amount: number | null;
  claim_status: string | null;
  cancelled: boolean;
};

export type DriverReportRow = {
  id: string;
  name: string;
  current: DriverFigures;
  previous: DriverFigures;
  entries: { trips: TripEntry[]; incidents: IncidentEntry[] };
  separate: { cancelled_trips: TripEntry[]; cancelled_incidents: IncidentEntry[] };
};

export type DriversReport = {
  period: ReportPeriod;
  previous_period: ReportPeriod;
  filters: SummaryReport['filters'];
  drivers: DriverReportRow[];
};

export type ExpenseTotals = {
  expense_with_invoice_cents: number;
  expense_without_invoice_cents: number;
  expense_invoice_difference_cents: number;
  expense_total_cents: number;
};

export type CategoryTotals = ExpenseTotals & { id: string; name: string };

export type ExpensesReport = {
  period: ReportPeriod;
  previous_period: ReportPeriod;
  filters: SummaryReport['filters'];
  current: ExpenseTotals;
  previous: ExpenseTotals;
  categories: CategoryTotals[];
  previous_categories: CategoryTotals[];
  entries: { expenses: ExpenseEntry[] };
  missing_invoices: ExpenseEntry[];
  separate: SeparateEntries;
};

export type FuelUseReport = {
  period: ReportPeriod;
  previous_period: ReportPeriod;
  filters: SummaryReport['filters'];
  current: { unusual_count: number };
  previous: { unusual_count: number };
  fills: {
    id: string;
    date: string;
    vehicle: string;
    registration_number: string;
    litres: string;
    km_per_litre: string | null;
    cancelled: boolean;
  }[];
  separate: {
    cancelled_fills: {
      id: string;
      date: string;
      registration_number: string;
      litres: string;
    }[];
  };
};

export type RenewalsReport = {
  as_of: string;
  period: ReportPeriod;
  filters: SummaryReport['filters'];
  current: {
    expiring_7: number;
    expiring_14: number;
    expiring_30: number;
    due_count: number;
  };
  documents: {
    id: string;
    registration_number: string;
    type: string;
    number: string;
    expires_on: string;
    expiry_status: string;
  }[];
};

export type UseReport = {
  period: ReportPeriod;
  previous_period: ReportPeriod;
  filters: SummaryReport['filters'];
  current: { used_days: number; idle_days: number; under_repair_days: number };
  previous: { used_days: number; idle_days: number; under_repair_days: number };
  vehicles: {
    id: string;
    registration_number: string;
    used_days: number;
    idle_days: number;
    under_repair_days: number;
  }[];
};

export type ReportSearch = {
  from?: string;
  to?: string;
  vehicle?: string;
  group?: string;
  driver?: string;
  open?: string;
  exported?: string;
  chart?: string;
};

export const summaryFigureRows: {
  key: keyof SummaryFigures;
  label: string;
  kind: 'count' | 'km' | 'litres' | 'money';
  open: string;
  chart: boolean;
}[] = [
  { key: 'trip_count', label: 'Trips', kind: 'count', open: 'trips', chart: true },
  { key: 'kilometres', label: 'Kilometres', kind: 'km', open: 'trips', chart: true },
  { key: 'fuel_litres', label: 'Fuel litres', kind: 'litres', open: 'fuel', chart: true },
  {
    key: 'fuel_fill_cost_cents',
    label: 'Fuel fill cost LKR',
    kind: 'money',
    open: 'fuel',
    chart: true,
  },
  {
    key: 'fuel_expense_cents',
    label: 'Fuel expense LKR',
    kind: 'money',
    open: 'expenses',
    chart: true,
  },
  {
    key: 'fuel_price_per_litre_cents',
    label: 'Fuel price per litre LKR',
    kind: 'money',
    open: 'fuel',
    chart: true,
  },
  {
    key: 'expense_with_invoice_cents',
    label: 'Expenses with invoice LKR',
    kind: 'money',
    open: 'with_invoice',
    chart: true,
  },
  {
    key: 'expense_without_invoice_cents',
    label: 'Expenses without invoice LKR',
    kind: 'money',
    open: 'without_invoice',
    chart: true,
  },
  {
    key: 'expense_invoice_difference_cents',
    label: 'Invoice difference LKR',
    kind: 'money',
    open: 'expenses',
    chart: true,
  },
  {
    key: 'expense_total_cents',
    label: 'Expense total LKR',
    kind: 'money',
    open: 'expenses',
    chart: true,
  },
];

export const expenseFigureRows: {
  key: keyof ExpenseTotals;
  label: string;
  open: string;
}[] = [
  { key: 'expense_with_invoice_cents', label: 'Expenses with invoice LKR', open: 'with_invoice' },
  {
    key: 'expense_without_invoice_cents',
    label: 'Expenses without invoice LKR',
    open: 'without_invoice',
  },
  { key: 'expense_invoice_difference_cents', label: 'Invoice difference LKR', open: 'expenses' },
  { key: 'expense_total_cents', label: 'Expense total LKR', open: 'expenses' },
];

const datePattern = /^\d{4}-\d{2}-\d{2}$/;

export function defaultPeriod(today = colomboToday()): ReportPeriod {
  return { from: `${today.slice(0, 7)}-01`, to: today };
}

export function periodFromSearch(search: ReportSearch, today = colomboToday()): ReportPeriod {
  const defaults = defaultPeriod(today);
  return {
    from: search.from && datePattern.test(search.from) ? search.from : defaults.from,
    to: search.to && datePattern.test(search.to) ? search.to : defaults.to,
  };
}

export function reportQuery(
  period: ReportPeriod,
  filters: {
    vehicle?: string;
    group?: string;
    driver?: string;
    open?: string;
    chart?: string;
  } = {},
): string {
  const params = new URLSearchParams();
  params.set('from', period.from);
  params.set('to', period.to);
  if (filters.vehicle) params.set('vehicle', filters.vehicle);
  if (filters.group) params.set('group', filters.group);
  if (filters.driver) params.set('driver', filters.driver);
  if (filters.open) params.set('open', filters.open);
  if (filters.chart === 'column' || filters.chart === 'pie') params.set('chart', filters.chart);
  return params.toString();
}

export function apiReportPath(
  path: string,
  period: ReportPeriod,
  filters: { vehicle?: string; group?: string; driver?: string } = {},
): string {
  return `${path}?${reportQuery(period, filters)}`;
}

export function formatFigure(
  kind: 'count' | 'km' | 'litres' | 'money',
  value: string | number | null,
): string {
  if (value === null) return '';
  if (kind === 'money') return formatCostLkr(Number(value));
  return String(value);
}

export function chartValue(figures: SummaryFigures, key: keyof SummaryFigures): number {
  if (key === 'fuel_litres') return figures.fuel_litres_hundredths;
  const value = figures[key];
  return typeof value === 'number' ? value : 0;
}

export function lookupName(lookups: ReportLookups, kind: 'vehicle' | 'driver', id: string): string {
  if (kind === 'vehicle') {
    return lookups.vehicles.find((vehicle) => vehicle.id === id)?.registration_number ?? id;
  }
  return lookups.drivers.find((driver) => driver.id === id)?.name ?? id;
}
