import { expect, it } from 'vitest';
import { documentTypeLabel, expiryLabel } from './documents';

it('labels document types and expiry windows from the API', () => {
  expect(documentTypeLabel('revenue_licence')).toBe('Revenue licence');
  expect(expiryLabel('expired')).toBe('Expired');
  expect(expiryLabel('expiring_7')).toBe('Expiring in 7 days');
  expect(expiryLabel('expiring_14')).toBe('Expiring in 14 days');
  expect(expiryLabel('expiring_30')).toBe('Expiring in 30 days');
  expect(expiryLabel('ok')).toBe('Current');
});
