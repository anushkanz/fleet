import type { StaffRole } from './roles';

export type NavIcon =
  | 'layout-dashboard'
  | 'truck'
  | 'upload'
  | 'calendar'
  | 'file-text'
  | 'book-open'
  | 'fuel'
  | 'wrench'
  | 'cog'
  | 'circle'
  | 'triangle-alert'
  | 'receipt'
  | 'calendar-days'
  | 'bar-chart-3'
  | 'scroll-text'
  | 'users'
  | 'list'
  | 'settings'
  | 'languages'
  | 'circle-help';

export type MenuItem = { href: string; label: string; icon: NavIcon };

export type MenuGroup = { id: string; label: string | null; items: MenuItem[] };

const groups: {
  id: string;
  label: string | null;
  items: { href: string; label: string; icon: NavIcon; roles: StaffRole[] }[];
}[] = [
  {
    id: 'home',
    label: null,
    items: [
      {
        href: '/',
        label: 'Home',
        icon: 'layout-dashboard',
        roles: ['super_admin', 'administrator', 'transport_manager', 'clerk', 'senior_manager'],
      },
    ],
  },
  {
    id: 'fleet',
    label: 'Fleet',
    items: [
      { href: '/vehicles', label: 'Vehicles', icon: 'truck', roles: ['transport_manager'] },
      { href: '/import', label: 'Import', icon: 'upload', roles: ['transport_manager'] },
      { href: '/jobs', label: 'Jobs', icon: 'calendar', roles: ['transport_manager'] },
      { href: '/documents', label: 'Documents', icon: 'file-text', roles: ['transport_manager'] },
    ],
  },
  {
    id: 'daily',
    label: 'Daily work',
    items: [
      {
        href: '/trips',
        label: 'Trips',
        icon: 'book-open',
        roles: ['transport_manager', 'clerk'],
      },
      { href: '/fuel', label: 'Fuel', icon: 'fuel', roles: ['transport_manager', 'clerk'] },
      { href: '/repairs', label: 'Repairs', icon: 'wrench', roles: ['transport_manager', 'clerk'] },
      {
        href: '/services',
        label: 'Services',
        icon: 'cog',
        roles: ['transport_manager', 'clerk'],
      },
      { href: '/tyres', label: 'Tyres', icon: 'circle', roles: ['transport_manager', 'clerk'] },
      {
        href: '/incidents',
        label: 'Incidents',
        icon: 'triangle-alert',
        roles: ['transport_manager', 'clerk'],
      },
    ],
  },
  {
    id: 'money',
    label: 'Money',
    items: [
      {
        href: '/expenses',
        label: 'Expenses',
        icon: 'receipt',
        roles: ['transport_manager', 'clerk'],
      },
      {
        href: '/invoices',
        label: 'Invoices',
        icon: 'file-text',
        roles: ['clerk', 'senior_manager'],
      },
      {
        href: '/months',
        label: 'Months',
        icon: 'calendar-days',
        roles: ['transport_manager', 'senior_manager'],
      },
    ],
  },
  {
    id: 'reports',
    label: 'Reports and history',
    items: [
      {
        href: '/reports',
        label: 'Reports',
        icon: 'bar-chart-3',
        roles: ['transport_manager', 'senior_manager'],
      },
      { href: '/history', label: 'History', icon: 'scroll-text', roles: ['senior_manager'] },
    ],
  },
  {
    id: 'admin',
    label: 'Administration',
    items: [
      { href: '/users', label: 'Users', icon: 'users', roles: ['super_admin', 'administrator'] },
      { href: '/lists', label: 'Lists', icon: 'list', roles: ['super_admin', 'administrator'] },
      {
        href: '/settings',
        label: 'Settings',
        icon: 'settings',
        roles: ['super_admin', 'administrator'],
      },
    ],
  },
  {
    id: 'help',
    label: 'Help',
    items: [
      {
        href: '/translations',
        label: 'Translations',
        icon: 'languages',
        roles: ['super_admin', 'administrator', 'transport_manager', 'clerk', 'senior_manager'],
      },
      {
        href: '/help',
        label: 'Help',
        icon: 'circle-help',
        roles: ['super_admin', 'administrator', 'transport_manager', 'clerk', 'senior_manager'],
      },
    ],
  },
];

function itemsFor(role: StaffRole): MenuItem[] {
  return groups.flatMap((group) =>
    group.items
      .filter((item) => item.roles.includes(role))
      .map(({ href, label, icon }) => ({ href, label, icon })),
  );
}

/** Screens this role may open. The API still checks permission on every request. */
export function menuFor(role: StaffRole): MenuItem[] {
  return itemsFor(role);
}

export function menuGroupsFor(role: StaffRole): MenuGroup[] {
  return groups
    .map((group) => ({
      id: group.id,
      label: group.label,
      items: group.items
        .filter((item) => item.roles.includes(role))
        .map(({ href, label, icon }) => ({ href, label, icon })),
    }))
    .filter((group) => group.items.length > 0);
}

export function canOpen(role: StaffRole, href: string): boolean {
  if (href === '/account' || href.startsWith('/account/')) return true;
  return menuFor(role).some(
    (item) => item.href === href || (item.href !== '/' && href.startsWith(`${item.href}/`)),
  );
}
