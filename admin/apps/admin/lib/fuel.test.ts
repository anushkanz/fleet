import { expect, it } from 'vitest';
import { costCentsFromRupees, fillsForVehicle, formatCostLkr, type FuelFill } from './fuel';

const fill = (vehicleId: string, id: string): FuelFill => ({
  id,
  date: '2026-12-25',
  vehicle: { id: vehicleId, registration_number: 'WP CAB-1234' },
  mileage: 12040,
  litres: '40.50',
  cost: 125050,
  full_tank: true,
  method: 'cash',
  card_last_four: null,
  coupon_code: null,
  km_per_litre: '6.00',
  warnings: [],
  cancelled: false,
  cancellation_reason: null,
});

it('keeps the fills for one vehicle', () => {
  expect(
    fillsForVehicle([fill('van', 'a'), fill('car', 'b')], 'van').map((item) => item.id),
  ).toEqual(['a']);
});

it('turns LKR rupees into whole cents and shows cents as rupees', () => {
  expect(costCentsFromRupees('1250.50')).toBe(125050);
  expect(costCentsFromRupees('1250')).toBe(125000);
  expect(costCentsFromRupees('12.5')).toBe(1250);
  expect(costCentsFromRupees('12.555')).toBeNull();
  expect(formatCostLkr(125050)).toBe('1250.50');
});
