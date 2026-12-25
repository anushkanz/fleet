import type { VehicleDocument } from './documents';
import { statusLabel, type Vehicle } from './vehicles';

export type Job = {
  id: string;
  purpose: string;
  destination: string;
  planned_start: string;
  planned_end: string;
  vehicle: { id: string; registration_number: string };
  driver: { id: string; name: string };
  warnings_confirmed: boolean;
  cancelled: boolean;
  cancellation_reason: string | null;
};

export type Driver = {
  id: string;
  name: string;
  contact_details: string;
  licence_number: string;
  licence_classes: string[];
  licence_expiry: string;
  cancelled: boolean;
  cancellation_reason: string | null;
  not_working: boolean;
};

export type JobActionState = {
  message: string;
  warnings: string[];
} | null;

const colombo = 'Asia/Colombo';

export function colomboToday(now = new Date()): string {
  return colomboDate(now.toISOString());
}

export function colomboDate(iso: string): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: colombo,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date(iso));
}

export function formatColombo(iso: string): string {
  return new Intl.DateTimeFormat('en-GB', {
    timeZone: colombo,
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).format(new Date(iso));
}

export function toColomboInput(iso: string): string {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: colombo,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(new Date(iso));
  const value = (type: Intl.DateTimeFormatPartTypes) =>
    parts.find((part) => part.type === type)?.value ?? '';

  return `${value('year')}-${value('month')}-${value('day')}T${value('hour')}:${value('minute')}`;
}

export function fromColomboInput(value: string): string {
  return `${value}:00+05:30`;
}

export function addDays(date: string, days: number): string {
  const next = new Date(`${date}T00:00:00+05:30`);
  next.setUTCDate(next.getUTCDate() + days);
  return colomboDate(next.toISOString());
}

export function weekStart(date: string): string {
  const weekday = new Intl.DateTimeFormat('en-GB', {
    timeZone: colombo,
    weekday: 'short',
  }).format(new Date(`${date}T00:00:00+05:30`));
  const offset = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].indexOf(weekday);
  return addDays(date, offset === -1 ? 0 : -offset);
}

export function weekDays(start: string): string[] {
  return Array.from({ length: 7 }, (_, index) => addDays(start, index));
}

export function jobTouchesDay(job: Job, day: string): boolean {
  const start = new Date(`${day}T00:00:00+05:30`).getTime();
  const end = new Date(`${addDays(day, 1)}T00:00:00+05:30`).getTime();
  return new Date(job.planned_start).getTime() < end && new Date(job.planned_end).getTime() > start;
}

export function currentDocument(
  documents: VehicleDocument[],
  type: VehicleDocument['type'],
): VehicleDocument | undefined {
  return documents.find((document) => document.current && document.type === type);
}

export function vehicleNotes(vehicle: Vehicle, documents: VehicleDocument[]): string[] {
  const notes: string[] = [];
  if (vehicle.status === 'under_repair') notes.push('This vehicle is under repair.');
  if (vehicle.service_blocked) notes.push('This vehicle is past the service grace period.');
  if (vehicle.status === 'disposed') notes.push('This vehicle is disposed.');
  if (vehicle.cancelled) notes.push('This vehicle is cancelled.');

  const insurance = currentDocument(documents, 'insurance');
  if (!insurance) notes.push('This vehicle has no current insurance.');
  else if (insurance.expiry_status === 'expired') notes.push('This vehicle has expired insurance.');

  const revenue = currentDocument(documents, 'revenue_licence');
  if (!revenue) notes.push('This vehicle has no current revenue licence.');
  else if (revenue.expiry_status === 'expired') {
    notes.push('This vehicle has an expired revenue licence.');
  }

  if (notes.length === 0) notes.push(statusLabel(vehicle.status));
  return notes;
}

export function driverNotes(driver: Driver, today = colomboToday()): string[] {
  const notes: string[] = [];
  if (driver.cancelled) notes.push('This driver is cancelled.');
  if (driver.not_working) notes.push('This driver is on leave or not working.');
  if (driver.licence_expiry < today) notes.push('This driver has an expired licence.');
  return notes;
}

export function optionLabel(name: string, notes: string[]): string {
  return notes.length === 0 ? name : `${name} · ${notes.join(' ')}`;
}
