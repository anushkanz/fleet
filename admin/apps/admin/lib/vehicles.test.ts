import { expect, it } from 'vitest';
import { filterVehicles, type Vehicle } from './vehicles';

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

const bus: Vehicle = {
  ...van,
  id: '01JVEHICLE0000000000000002',
  registration_number: 'WP NA-8888',
  vehicle_type: { id: 'type-bus', name: 'Bus' },
  status: 'under_repair',
};

it('searches registration, type, group and ownership', () => {
  expect(filterVehicles([van, bus], { q: 'cab-1234' }).map((vehicle) => vehicle.id)).toEqual([
    van.id,
  ]);
  expect(filterVehicles([van, bus], { q: 'bus' }).map((vehicle) => vehicle.id)).toEqual([bus.id]);
});

it('filters by status, type and group', () => {
  expect(filterVehicles([van, bus], { status: 'under_repair' })).toEqual([bus]);
  expect(filterVehicles([van, bus], { type: 'type-van' })).toEqual([van]);
  expect(filterVehicles([van, bus], { group: 'group-colombo' })).toHaveLength(2);
});
