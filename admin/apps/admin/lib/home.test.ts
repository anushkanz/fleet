import { expect, it } from 'vitest';
import {
  activeVehicles,
  startPath,
  statusCounts,
  todaysJobs,
  vehicleBoardRows,
  vehiclesUnderRepair,
} from './home';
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
  service_status: 'due',
  service_blocked: true,
};

const car: Vehicle = {
  ...van,
  id: '01JVEHICLE0000000000000002',
  registration_number: 'WP CAB-5678',
  status: 'available',
  current_mileage: 8000,
  service_status: 'ok',
  service_blocked: false,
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

it('leaves cancelled vehicles out of the Home fleet counts and board', () => {
  const cancelled = { ...car, id: '01JVEHICLE0000000000000003', cancelled: true };

  expect(activeVehicles([van, car, cancelled])).toEqual([van, car]);
  expect(
    statusCounts([
      van,
      car,
      cancelled,
      { ...car, status: 'in_use' },
      { ...car, status: 'disposed' },
    ]),
  ).toEqual({
    available: 1,
    in_use: 1,
    under_repair: 1,
    disposed: 1,
  });
  expect(statusCounts([cancelled])).toEqual({
    available: 0,
    in_use: 0,
    under_repair: 0,
    disposed: 0,
  });
  expect(vehicleBoardRows([van, cancelled])).toEqual([
    {
      id: van.id,
      registration_number: 'WP CAB-1234',
      group: 'Colombo',
      status: 'under_repair',
      current_mileage: 12000,
      service_status: 'due',
      service_blocked: true,
    },
  ]);
});

it('starts a senior manager on Reports', () => {
  expect(startPath('senior_manager')).toBe('/reports');
  expect(startPath('transport_manager')).toBe('/');
  expect(startPath('clerk')).toBe('/');
});
