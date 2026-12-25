import { expect, it } from 'vitest';
import { startPath, todaysJobs, vehiclesUnderRepair } from './home';
import type { Job } from './jobs';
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
  status: 'under_repair',
  tank_size: 70,
  current_mileage: 12000,
  cancelled: false,
  cancellation_reason: null,
};

it('keeps jobs that touch today in Asia/Colombo and skips cancelled jobs', () => {
  expect(todaysJobs([job], '2026-12-25')).toEqual([job]);
  expect(todaysJobs([{ ...job, cancelled: true }], '2026-12-25')).toEqual([]);
  expect(todaysJobs([job], '2026-12-26')).toEqual([]);
});

it('lists vehicles that are under repair and not cancelled', () => {
  expect(vehiclesUnderRepair([van])).toEqual([van]);
  expect(vehiclesUnderRepair([{ ...van, cancelled: true }])).toEqual([]);
  expect(vehiclesUnderRepair([{ ...van, status: 'available' }])).toEqual([]);
});

it('starts a senior manager on Reports', () => {
  expect(startPath('senior_manager')).toBe('/reports');
  expect(startPath('transport_manager')).toBe('/');
  expect(startPath('clerk')).toBe('/');
});
