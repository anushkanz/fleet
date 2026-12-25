import type { StaffRole } from './roles';

export type MenuItem = { href: string; label: string };

const items: { href: string; label: string; roles: StaffRole[] }[] = [
  {
    href: '/',
    label: 'Home',
    roles: ['super_admin', 'administrator', 'transport_manager', 'clerk', 'senior_manager'],
  },
  { href: '/users', label: 'Users', roles: ['super_admin', 'administrator'] },
  { href: '/lists', label: 'Lists', roles: ['super_admin', 'administrator'] },
  { href: '/settings', label: 'Settings', roles: ['super_admin', 'administrator'] },
  { href: '/vehicles', label: 'Vehicles', roles: ['transport_manager'] },
  { href: '/import', label: 'Import', roles: ['transport_manager'] },
  { href: '/jobs', label: 'Jobs', roles: ['transport_manager'] },
  { href: '/trips', label: 'Trips', roles: ['transport_manager', 'clerk'] },
  { href: '/fuel', label: 'Fuel', roles: ['transport_manager', 'clerk'] },
  { href: '/repairs', label: 'Repairs', roles: ['transport_manager', 'clerk'] },
  { href: '/services', label: 'Services', roles: ['transport_manager', 'clerk'] },
  { href: '/tyres', label: 'Tyres', roles: ['transport_manager', 'clerk'] },
  { href: '/incidents', label: 'Incidents', roles: ['transport_manager', 'clerk'] },
  { href: '/documents', label: 'Documents', roles: ['transport_manager'] },
  { href: '/expenses', label: 'Expenses', roles: ['transport_manager', 'clerk'] },
  { href: '/invoices', label: 'Invoices', roles: ['clerk', 'senior_manager'] },
  { href: '/months', label: 'Months', roles: ['transport_manager', 'senior_manager'] },
  { href: '/reports', label: 'Reports', roles: ['transport_manager', 'senior_manager'] },
  { href: '/history', label: 'History', roles: ['senior_manager'] },
  {
    href: '/translations',
    label: 'Translations',
    roles: ['super_admin', 'administrator', 'transport_manager', 'clerk', 'senior_manager'],
  },
  {
    href: '/help',
    label: 'Help',
    roles: ['super_admin', 'administrator', 'transport_manager', 'clerk', 'senior_manager'],
  },
];

/** Screens this role may open. The API still checks permission on every request. */
export function menuFor(role: StaffRole): MenuItem[] {
  return items
    .filter((item) => item.roles.includes(role))
    .map(({ href, label }) => ({ href, label }));
}

export function canOpen(role: StaffRole, href: string): boolean {
  return menuFor(role).some(
    (item) => item.href === href || (item.href !== '/' && href.startsWith(`${item.href}/`)),
  );
}
