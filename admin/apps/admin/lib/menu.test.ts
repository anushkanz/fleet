import { expect, it } from 'vitest';
import { canOpen, menuFor, menuGroupsFor } from './menu';
import { staffRoles, type StaffRole } from './roles';

it('shows every role only the screens the business rules allow', () => {
  const labels = (role: StaffRole) => menuFor(role).map((item) => item.label);
  const grouped = (role: StaffRole) => menuGroupsFor(role).map((group) => group.label);

  expect(labels('super_admin')).toEqual([
    'Home',
    'Users',
    'Lists',
    'Settings',
    'Translations',
    'Help',
  ]);
  expect(labels('administrator')).toEqual([
    'Home',
    'Users',
    'Lists',
    'Settings',
    'Translations',
    'Help',
  ]);
  expect(labels('transport_manager')).toEqual([
    'Home',
    'Vehicles',
    'Import',
    'Jobs',
    'Documents',
    'Trips',
    'Fuel',
    'Repairs',
    'Services',
    'Tyres',
    'Incidents',
    'Expenses',
    'Months',
    'Reports',
    'Translations',
    'Help',
  ]);
  expect(grouped('transport_manager')).toEqual([
    null,
    'Fleet',
    'Daily work',
    'Money',
    'Reports and history',
    'Help',
  ]);
  expect(grouped('clerk')).toEqual([null, 'Daily work', 'Money', 'Help']);
  expect(grouped('super_admin')).toEqual([null, 'Administration', 'Help']);
  expect(labels('clerk')).toEqual([
    'Home',
    'Trips',
    'Fuel',
    'Repairs',
    'Services',
    'Tyres',
    'Incidents',
    'Expenses',
    'Invoices',
    'Translations',
    'Help',
  ]);
  expect(labels('senior_manager')).toEqual([
    'Home',
    'Invoices',
    'Months',
    'Reports',
    'History',
    'Translations',
    'Help',
  ]);
});

it('does not let a clerk open users, or a senior manager change records', () => {
  expect(canOpen('clerk', '/users')).toBe(false);
  expect(canOpen('senior_manager', '/expenses')).toBe(false);
  expect(canOpen('administrator', '/trips')).toBe(false);
  expect(canOpen('super_admin', '/history')).toBe(false);
  expect(canOpen('administrator', '/users/new')).toBe(true);
  expect(canOpen('clerk', '/users/new')).toBe(false);
  expect(canOpen('administrator', '/lists')).toBe(true);
  expect(canOpen('administrator', '/settings')).toBe(true);
  expect(canOpen('clerk', '/lists')).toBe(false);
  expect(canOpen('clerk', '/settings')).toBe(false);
  expect(canOpen('transport_manager', '/lists')).toBe(false);
  expect(canOpen('transport_manager', '/vehicles/new')).toBe(true);
  expect(canOpen('transport_manager', '/import')).toBe(true);
  expect(canOpen('clerk', '/import')).toBe(false);
  expect(canOpen('transport_manager', '/jobs/new')).toBe(true);
  expect(canOpen('transport_manager', '/drivers')).toBe(false);
  expect(canOpen('clerk', '/drivers')).toBe(false);
  expect(canOpen('administrator', '/drivers')).toBe(false);
  expect(canOpen('super_admin', '/drivers')).toBe(false);
  expect(canOpen('senior_manager', '/drivers')).toBe(false);
  expect(canOpen('clerk', '/jobs')).toBe(false);
  expect(canOpen('clerk', '/vehicles')).toBe(false);
  expect(canOpen('clerk', '/fuel')).toBe(true);
  expect(canOpen('transport_manager', '/fuel')).toBe(true);
  expect(canOpen('administrator', '/fuel')).toBe(false);
  expect(canOpen('senior_manager', '/fuel')).toBe(false);
  expect(canOpen('transport_manager', '/reports')).toBe(true);
  expect(canOpen('senior_manager', '/reports/vehicles')).toBe(true);
  expect(canOpen('clerk', '/reports')).toBe(false);
  expect(canOpen('administrator', '/reports')).toBe(false);
  expect(canOpen('super_admin', '/reports')).toBe(false);
  expect(canOpen('super_admin', '/fuel')).toBe(false);
  expect(canOpen('clerk', '/trips')).toBe(true);
  expect(canOpen('clerk', '/trips/example')).toBe(true);
  expect(canOpen('transport_manager', '/trips/example')).toBe(true);
  expect(canOpen('administrator', '/trips/example')).toBe(false);
  expect(canOpen('senior_manager', '/settings')).toBe(false);
});

it('gives every role a home item', () => {
  for (const role of staffRoles) {
    expect(menuFor(role)[0]).toMatchObject({ href: '/', label: 'Home' });
    expect(canOpen(role, '/account')).toBe(true);
  }
});

it('checks every screen for every role', () => {
  const screens: { href: string; roles: StaffRole[] }[] = [
    { href: '/', roles: [...staffRoles] },
    { href: '/users', roles: ['super_admin', 'administrator'] },
    { href: '/users/new', roles: ['super_admin', 'administrator'] },
    { href: '/lists', roles: ['super_admin', 'administrator'] },
    { href: '/settings', roles: ['super_admin', 'administrator'] },
    { href: '/vehicles', roles: ['transport_manager'] },
    { href: '/vehicles/new', roles: ['transport_manager'] },
    { href: '/import', roles: ['transport_manager'] },
    { href: '/jobs', roles: ['transport_manager'] },
    { href: '/jobs/new', roles: ['transport_manager'] },
    { href: '/documents', roles: ['transport_manager'] },
    { href: '/trips', roles: ['transport_manager', 'clerk'] },
    { href: '/fuel', roles: ['transport_manager', 'clerk'] },
    { href: '/repairs', roles: ['transport_manager', 'clerk'] },
    { href: '/services', roles: ['transport_manager', 'clerk'] },
    { href: '/services/example', roles: ['transport_manager', 'clerk'] },
    { href: '/tyres', roles: ['transport_manager', 'clerk'] },
    { href: '/tyres/example', roles: ['transport_manager', 'clerk'] },
    { href: '/incidents', roles: ['transport_manager', 'clerk'] },
    { href: '/incidents/example', roles: ['transport_manager', 'clerk'] },
    { href: '/expenses', roles: ['transport_manager', 'clerk'] },
    { href: '/invoices', roles: ['clerk', 'senior_manager'] },
    { href: '/invoices/new', roles: ['clerk', 'senior_manager'] },
    { href: '/months', roles: ['transport_manager', 'senior_manager'] },
    { href: '/reports', roles: ['transport_manager', 'senior_manager'] },
    { href: '/reports/vehicles', roles: ['transport_manager', 'senior_manager'] },
    { href: '/reports/groups', roles: ['transport_manager', 'senior_manager'] },
    { href: '/reports/drivers', roles: ['transport_manager', 'senior_manager'] },
    { href: '/reports/expenses', roles: ['transport_manager', 'senior_manager'] },
    { href: '/history', roles: ['senior_manager'] },
    { href: '/translations', roles: [...staffRoles] },
    { href: '/help', roles: [...staffRoles] },
    { href: '/account', roles: [...staffRoles] },
  ];

  for (const screen of screens) {
    for (const role of staffRoles) {
      expect(canOpen(role, screen.href)).toBe(screen.roles.includes(role));
    }
  }
});
