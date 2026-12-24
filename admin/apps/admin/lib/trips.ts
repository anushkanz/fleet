import type { Job } from './jobs';
import type { Vehicle } from './vehicles';

export const tripUses = [
  { value: 'official', label: 'Official' },
  { value: 'private', label: 'Private' },
] as const;

export const mismatchReasons = [
  { value: 'missing_page', label: 'Missing page' },
  { value: 'replaced_meter', label: 'Replaced meter' },
  { value: 'other', label: 'Other' },
] as const;

export type TripUse = (typeof tripUses)[number]['value'];
export type MismatchReason = (typeof mismatchReasons)[number]['value'];

export type TripDriver = {
  id: string;
  name: string;
  cancelled: boolean;
};

export type Trip = {
  id: string;
  date: string;
  vehicle: { id: string; registration_number: string };
  driver: { id: string; name: string };
  start_mileage: number;
  end_mileage: number;
  details: string;
  use: TripUse;
  job: { id: string; purpose: string } | null;
  mismatch_reason: MismatchReason | null;
  photo: { id: string; original_name: string } | null;
  reviewed: boolean;
  needs_review: boolean;
  cancelled: boolean;
  cancellation_reason: string | null;
};

export type TripLine = {
  key: string;
  date: string;
  driver: string;
  start_mileage: string;
  end_mileage: string;
  details: string;
  use: TripUse;
  job: string;
  mismatch_reason: string;
  problem: string | null;
  idempotencyKey: string;
};

export function remainingTrips(trips: Trip[], vehicleId: string): Trip[] {
  return trips
    .filter((trip) => trip.vehicle.id === vehicleId && !trip.cancelled)
    .sort((left, right) => left.date.localeCompare(right.date) || left.id.localeCompare(right.id));
}

export function lastEndMileage(vehicle: Vehicle, trips: Trip[]): number {
  const remaining = remainingTrips(trips, vehicle.id);
  const last = remaining.at(-1);
  return last ? last.end_mileage : vehicle.current_mileage;
}

export function lineIsComplete(line: TripLine): boolean {
  return (
    line.date !== '' &&
    line.driver !== '' &&
    line.start_mileage !== '' &&
    line.end_mileage !== '' &&
    line.details.trim() !== ''
  );
}

export function needsMismatchReason(start: string, expected: number | null): boolean {
  if (expected === null || start === '') return false;
  return Number(start) !== expected;
}

export function jobChoices(jobs: Job[]): Job[] {
  return jobs.filter((job) => !job.cancelled);
}

export function tripUseLabel(value: string): string {
  return tripUses.find((item) => item.value === value)?.label ?? value;
}

export function mismatchLabel(value: string | null): string {
  if (value === null) return '';
  return mismatchReasons.find((item) => item.value === value)?.label ?? value;
}
