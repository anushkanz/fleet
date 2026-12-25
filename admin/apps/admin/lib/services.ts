export type ServiceTypePlan = {
  id: string;
  vehicle_type: { id: string; name: string };
  name: string;
  interval_km: number;
  interval_months: number;
  cancelled: boolean;
  cancellation_reason: string | null;
};

export type ServicePlan = {
  id: string;
  vehicle: { id: string; registration_number: string; current_mileage: number };
  type_plan: { id: string; name: string } | null;
  name: string;
  interval_km: number;
  interval_months: number;
  started_on: string;
  started_mileage: number;
  last_serviced_on: string;
  last_serviced_mileage: number;
  due_on: string;
  due_mileage: number;
  status: 'ok' | 'warning' | 'due' | 'overdue';
  blocked: boolean;
  cancelled: boolean;
  cancellation_reason: string | null;
};

export type ServiceRecord = {
  id: string;
  vehicle: { id: string; registration_number: string };
  plan: { id: string; name: string };
  serviced_on: string;
  mileage: number;
  work_done: string;
  cancelled: boolean;
  cancellation_reason: string | null;
};

export function serviceStatusLabel(status: string): string {
  if (status === 'warning') return 'Warning';
  if (status === 'due') return 'Due';
  if (status === 'overdue') return 'Overdue';
  return 'OK';
}
