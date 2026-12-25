import { expect, it } from 'vitest';
import {
  emptyTripLineFields,
  lastEndMileage,
  lineFuelIsComplete,
  lineHasFuelFill,
  lineIsComplete,
  needsMismatchReason,
  remainingTrips,
  type Trip,
  type TripLine,
} from './trips';
import type { Vehicle } from './vehicles';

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

const trip = (overrides: Partial<Trip> = {}): Trip => ({
  id: '01JTRIP0000000000000000001',
  date: '2026-12-24',
  vehicle: { id: van.id, registration_number: van.registration_number },
  driver: { id: '01JDRIVER00000000000000001', name: 'Nimal Perera' },
  start_mileage: 12000,
  end_mileage: 12040,
  details: 'Office run',
  use: 'official',
  job: null,
  mismatch_reason: null,
  photo: null,
  reviewed: false,
  needs_review: true,
  cancelled: false,
  cancellation_reason: null,
  ...overrides,
});

it('fills the last end mileage, or the current mileage when there is no earlier trip', () => {
  expect(lastEndMileage(van, [])).toBe(12000);
  expect(lastEndMileage(van, [trip()])).toBe(12040);
  expect(lastEndMileage(van, [trip({ cancelled: true })])).toBe(12000);
  expect(
    lastEndMileage(van, [
      trip({ id: '01JTRIP0000000000000000002', date: '2026-12-25', end_mileage: 12080 }),
      trip(),
    ]),
  ).toBe(12080);
});

it('ignores trips for another vehicle when finding the last end mileage', () => {
  expect(
    remainingTrips(
      [trip({ vehicle: { id: 'other', registration_number: 'WP CAB-9999' } })],
      van.id,
    ),
  ).toEqual([]);
});

const line = (overrides: Partial<TripLine> = {}): TripLine => ({
  key: '1',
  date: '2026-12-24',
  driver: 'd',
  start_mileage: '12000',
  end_mileage: '12040',
  details: 'Office run',
  use: 'official',
  job: '',
  mismatch_reason: '',
  ...emptyTripLineFields(),
  problem: null,
  idempotencyKey: 'k',
  ...overrides,
});

it('marks a line complete only when the paper fields are filled', () => {
  expect(lineIsComplete(line())).toBe(true);
  expect(lineIsComplete(line({ driver: '' }))).toBe(false);
});

it('saves a fuel fill only when litres and cost are both filled', () => {
  expect(lineHasFuelFill(line())).toBe(false);
  expect(lineHasFuelFill(line({ litres: '40.50' }))).toBe(false);
  expect(lineHasFuelFill(line({ cost: '1250.50' }))).toBe(false);
  expect(lineHasFuelFill(line({ litres: '40.50', cost: '1250.50' }))).toBe(true);
});

it('asks for fuel mileage, method, full tank, card last four and coupon code when a fill is entered', () => {
  expect(lineFuelIsComplete(line({ litres: '40.50' }))).toBe(true);
  expect(lineFuelIsComplete(line({ litres: '40.50', cost: '1250.50' }))).toBe(false);
  expect(
    lineFuelIsComplete(
      line({
        litres: '40.50',
        cost: '1250.50',
        fuel_mileage: '12040',
        method: 'cash',
        full_tank: 'yes',
        supplier_name: 'Lane Fuel',
      }),
    ),
  ).toBe(true);
  expect(
    lineFuelIsComplete(
      line({
        litres: '40.50',
        cost: '1250.50',
        fuel_mileage: '12040',
        method: 'card',
        full_tank: 'no',
      }),
    ),
  ).toBe(false);
  expect(
    lineFuelIsComplete(
      line({
        litres: '40.50',
        cost: '1250.50',
        fuel_mileage: '12040',
        method: 'card',
        full_tank: 'no',
        card_last_four: '4242',
        supplier: '01JSUPCITY000000000000000',
      }),
    ),
  ).toBe(true);
  expect(
    lineFuelIsComplete(
      line({
        litres: '40.50',
        cost: '1250.50',
        fuel_mileage: '12040',
        method: 'coupon',
        full_tank: 'yes',
        supplier_name: 'Lane Fuel',
      }),
    ),
  ).toBe(false);
  expect(
    lineFuelIsComplete(
      line({
        litres: '40.50',
        cost: '1250.50',
        fuel_mileage: '12040',
        method: 'coupon',
        full_tank: 'yes',
        coupon_code: 'CPN-100',
        supplier_name: 'Lane Fuel',
      }),
    ),
  ).toBe(true);
});

it('asks for a mismatch reason when the start does not match the filled mileage', () => {
  expect(needsMismatchReason('12000', 12000)).toBe(false);
  expect(needsMismatchReason('11900', 12000)).toBe(true);
});
