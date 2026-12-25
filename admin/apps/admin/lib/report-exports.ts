export type ReportExport = {
  id: string;
  report: string;
  format: 'pdf' | 'xlsx';
  include_charts: boolean;
  from: string;
  to: string;
  vehicle: string | null;
  group: string | null;
  driver: string | null;
  status: 'queued' | 'ready' | 'failed' | 'expired';
  original_name: string | null;
  failure_message: string | null;
  ready_at: string | null;
  expires_at: string;
};

export const reportExportLabels: Record<string, string> = {
  fleet: 'Fleet summary',
  vehicles: 'Vehicle reports',
  vehicle: 'Vehicle report',
  groups: 'Group reports',
  drivers: 'Driver reports',
  expenses: 'Expense reports',
  fuel: 'Fuel use report',
  renewals: 'Renewals due',
  use: 'Vehicle use report',
};
