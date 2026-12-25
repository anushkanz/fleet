export type VehiclePart = {
  id: string;
  vehicle: { id: string; registration_number: string; current_mileage: number };
  kind: 'tyre' | 'battery';
  fitted_on: string;
  fitted_mileage: number;
  position: string;
  life_km: number;
  life_months: number;
  end_on: string;
  end_mileage: number;
  status: 'ok' | 'warning' | 'due';
  replaced: boolean;
  replaced_by: string | null;
  cancelled: boolean;
  cancellation_reason: string | null;
};

export function partKindLabel(kind: string): string {
  return kind === 'battery' ? 'Battery' : 'Tyre';
}

export function partStatusLabel(status: string): string {
  if (status === 'warning') return 'Warning';
  if (status === 'due') return 'Due';
  return 'OK';
}
