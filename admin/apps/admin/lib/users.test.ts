import { expect, it } from 'vitest';
import { assignableRoles, canManageTarget } from './users';

it('lets only a super admin manage administrators', () => {
  expect(canManageTarget('super_admin', 'administrator')).toBe(true);
  expect(canManageTarget('super_admin', 'super_admin')).toBe(true);
  expect(canManageTarget('administrator', 'clerk')).toBe(true);
  expect(canManageTarget('administrator', 'administrator')).toBe(false);
  expect(canManageTarget('administrator', 'super_admin')).toBe(false);
  expect(canManageTarget('clerk', 'clerk')).toBe(false);
});

it('offers an administrator only the roles they may assign', () => {
  expect(assignableRoles('administrator')).toEqual([
    'transport_manager',
    'clerk',
    'senior_manager',
  ]);
  expect(assignableRoles('super_admin')).toEqual([
    'super_admin',
    'administrator',
    'transport_manager',
    'clerk',
    'senior_manager',
  ]);
});
