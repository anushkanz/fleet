export const fuelMethods = [
  { value: 'card', label: 'Card' },
  { value: 'coupon', label: 'Coupon' },
  { value: 'cash', label: 'Cash' },
] as const;

export type FuelMethod = (typeof fuelMethods)[number]['value'];

export type FuelWarning = {
  code: 'tank_size' | 'unusual_use' | 'weekly_quota';
  message: string;
};

export type FuelFill = {
  id: string;
  date: string;
  vehicle: { id: string; registration_number: string };
  mileage: number;
  litres: string;
  cost: number;
  full_tank: boolean;
  method: FuelMethod;
  card_last_four: string | null;
  coupon_code: string | null;
  km_per_litre: string | null;
  warnings: FuelWarning[];
  cancelled: boolean;
  cancellation_reason: string | null;
};

export function fuelMethodLabel(value: string): string {
  return fuelMethods.find((item) => item.value === value)?.label ?? value;
}

export function fillsForVehicle(fills: FuelFill[], vehicleId: string): FuelFill[] {
  return fills.filter((fill) => fill.vehicle.id === vehicleId);
}

export function formatCostLkr(cents: number): string {
  return (cents / 100).toFixed(2);
}

export function costCentsFromRupees(value: string): number | null {
  const trimmed = value.trim();
  if (!/^\d+(\.\d{1,2})?$/.test(trimmed)) return null;
  const [rupees, fraction = ''] = trimmed.split('.');
  return Number(rupees) * 100 + Number(fraction.padEnd(2, '0'));
}

export function warningText(warnings: FuelWarning[]): string {
  return warnings.map((warning) => warning.message).join(' ');
}
