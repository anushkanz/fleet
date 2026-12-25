import { expect, it } from 'vitest';
import { monthLabel } from './months';

it('names a calendar month', () => {
  expect(monthLabel(2026, 12)).toBe('December 2026');
});
