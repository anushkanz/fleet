import { expect, it } from 'vitest';
import { userInitials } from './user-menu';

it('builds initials from a staff name', () => {
  expect(userInitials('Casey Clerk')).toBe('CC');
  expect(userInitials('Anu')).toBe('AN');
  expect(userInitials('')).toBe('?');
});
