import Link from 'next/link';
import { reportQuery, type ReportPeriod } from '@/lib/reports';

const links = [
  { href: '/reports', label: 'Fleet summary' },
  { href: '/reports/vehicles', label: 'Vehicles' },
  { href: '/reports/groups', label: 'Groups' },
  { href: '/reports/drivers', label: 'Drivers' },
  { href: '/reports/expenses', label: 'Expenses' },
  { href: '/reports/fuel', label: 'Fuel use' },
  { href: '/reports/renewals', label: 'Renewals' },
  { href: '/reports/use', label: 'Vehicle use' },
];

export function ReportNav({
  current,
  period,
  filters,
}: {
  current: string;
  period: ReportPeriod;
  filters: { vehicle?: string; group?: string; driver?: string };
}) {
  const query = reportQuery(period, filters);

  return (
    <nav aria-label="Reports" className="flex flex-wrap gap-3">
      {links.map((link) => (
        <Link
          key={link.href}
          href={`${link.href}?${query}`}
          className={link.href === current ? 'font-medium' : 'text-accent underline'}
          aria-current={link.href === current ? 'page' : undefined}
        >
          {link.label}
        </Link>
      ))}
    </nav>
  );
}
