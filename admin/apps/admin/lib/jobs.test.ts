import { expect, it } from 'vitest';
import type { VehicleDocument } from './documents';
import {
  addDays,
  colomboDate,
  driverNotes,
  formatColombo,
  fromColomboInput,
  jobTouchesDay,
  toColomboInput,
  vehicleNotes,
  weekStart,
  type Driver,
  type Job,
} from './jobs';
import type { Vehicle } from './vehicles';

const job: Job = {
  id: '01JJOB00000000000000000001',
  purpose: 'Office run',
  destination: 'Kandy',
  planned_start: '2026-12-25T02:30:00+00:00',
  planned_end: '2026-12-25T06:30:00+00:00',
  vehicle: { id: '01JVEHICLE0000000000000001', registration_number: 'WP CAB-1234' },
  driver: { id: '01JDRIVER00000000000000001', name: 'Nimal Perera' },
  warnings_confirmed: false,
  cancelled: false,
  cancellation_reason: null,
};

const van: Vehicle = {
  id: '01JVEHICLE0000000000000001',
  registration_number: 'WP CAB-1234',
  vehicle_type: { id: 'type-van', name: 'Van' },
  vehicle_group: { id: 'group-colombo', name: 'Colombo' },
  fuel_type: { id: 'fuel-diesel', name: 'Diesel' },
  ownership: 'Organisation',
  status: 'available',
  tank_size: 70,
  current_mileage: 12000,
  cancelled: false,
  cancellation_reason: null,
};

const insurance: VehicleDocument = {
  id: '01JDOC0000000000000000001',
  type: 'insurance',
  number: 'INS-100',
  starts_on: '2026-01-01',
  expires_on: '2027-06-30',
  file: { id: 'file-1', original_name: 'cover.pdf' },
  current: true,
  expiry_status: 'ok',
};

const revenue: VehicleDocument = {
  ...insurance,
  id: '01JDOC0000000000000000002',
  type: 'revenue_licence',
  number: 'REV-100',
};

it('shows job times in Asia/Colombo', () => {
  expect(colomboDate(job.planned_start)).toBe('2026-12-25');
  expect(toColomboInput(job.planned_start)).toBe('2026-12-25T08:00');
  expect(fromColomboInput('2026-12-25T08:00')).toBe('2026-12-25T08:00:00+05:30');
  expect(formatColombo(job.planned_start)).toContain('25 Dec 2026');
});

it('starts the calendar week on Monday in Asia/Colombo', () => {
  expect(weekStart('2026-12-25')).toBe('2026-12-21');
  expect(addDays('2026-12-21', 6)).toBe('2026-12-27');
  expect(jobTouchesDay(job, '2026-12-25')).toBe(true);
  expect(jobTouchesDay(job, '2026-12-24')).toBe(false);
});

it('shows why a vehicle or driver is blocked or needs a warning', () => {
  expect(vehicleNotes({ ...van, status: 'under_repair' }, [insurance, revenue])).toContain(
    'This vehicle is under repair.',
  );
  expect(vehicleNotes(van, [revenue])).toContain('This vehicle has no current insurance.');
  expect(vehicleNotes(van, [{ ...insurance, expiry_status: 'expired' }, revenue])).toContain(
    'This vehicle has expired insurance.',
  );

  const driver: Driver = {
    id: '01JDRIVER00000000000000001',
    name: 'Nimal Perera',
    contact_details: '077 000 0000',
    licence_number: 'B1234567',
    licence_classes: ['B'],
    licence_expiry: '2026-12-23',
    cancelled: false,
    cancellation_reason: null,
    not_working: false,
  };
  expect(driverNotes(driver, '2026-12-24')).toEqual(['This driver has an expired licence.']);
  expect(driverNotes({ ...driver, licence_expiry: '2026-12-24' }, '2026-12-24')).toEqual([]);
  expect(
    driverNotes({ ...driver, licence_expiry: '2026-12-24', not_working: true }, '2026-12-24'),
  ).toEqual(['This driver is on leave or not working.']);
});
