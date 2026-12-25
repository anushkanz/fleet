import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import {
  addDays,
  colomboToday,
  formatColombo,
  jobTouchesDay,
  weekDays,
  weekStart,
  type Driver,
  type Job,
} from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { DriverLeave } from './driver-leave';

export default async function JobsPage({
  searchParams,
}: {
  searchParams: Promise<{ by?: string; week?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/jobs')) notFound();

  const filters = await searchParams;
  const by = filters.by === 'driver' ? 'driver' : 'vehicle';
  const start = weekStart(
    filters.week && /^\d{4}-\d{2}-\d{2}$/.test(filters.week) ? filters.week : colomboToday(),
  );
  const days = weekDays(start);

  const api = await staffApi();
  const [{ jobs }, { vehicles }, { drivers }] = await Promise.all([
    api<{ jobs: Job[] }>('GET', '/jobs'),
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ drivers: Driver[] }>('GET', '/drivers'),
  ]);
  const weekJobs = jobs.filter((job) => days.some((day) => jobTouchesDay(job, day)));
  const rows =
    by === 'driver'
      ? drivers.map((driver) => ({ id: driver.id, label: driver.name }))
      : vehicles.map((vehicle) => ({ id: vehicle.id, label: vehicle.registration_number }));

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading
        title={t('Jobs')}
        screen="/jobs"
        action={
          <Link
            href="/jobs/new"
            className="inline-flex min-h-11 items-center rounded-control bg-accent px-4 font-medium text-accent-ink"
          >
            {t('Assign job')}
          </Link>
        }
      />
      <nav aria-label={t('Calendar')} className="flex flex-wrap gap-2">
        <Link
          href={`/jobs?by=vehicle&week=${start}`}
          className={`rounded-control px-3 py-2 ${by === 'vehicle' ? 'bg-accent text-accent-ink' : 'hover:bg-surface'}`}
        >
          {t('By vehicle')}
        </Link>
        <Link
          href={`/jobs?by=driver&week=${start}`}
          className={`rounded-control px-3 py-2 ${by === 'driver' ? 'bg-accent text-accent-ink' : 'hover:bg-surface'}`}
        >
          {t('By driver')}
        </Link>
        <Link
          href={`/jobs?by=${by}&week=${addDays(start, -7)}`}
          className="rounded-control px-3 py-2 hover:bg-surface"
        >
          {t('Previous week')}
        </Link>
        <Link
          href={`/jobs?by=${by}&week=${addDays(start, 7)}`}
          className="rounded-control px-3 py-2 hover:bg-surface"
        >
          {t('Next week')}
        </Link>
      </nav>
      <p className="text-sm text-muted">
        {t('Week of')} {start} {t('to')} {days[6]}. {t('Times are Asia/Colombo.')}
      </p>
      {rows.length === 0 ? (
        <p className="text-muted">
          {by === 'driver' ? t('No drivers yet.') : t('No vehicles yet.')}
        </p>
      ) : (
        <div className="min-w-0 overflow-x-auto">
          <table className="min-w-full border-collapse text-sm">
            <thead>
              <tr>
                <th className="border border-line bg-surface p-2 text-left">
                  {by === 'driver' ? t('Driver') : t('Vehicle')}
                </th>
                {days.map((day) => (
                  <th key={day} className="border border-line bg-surface p-2 text-left">
                    {day}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr key={row.id}>
                  <th className="border border-line bg-surface p-2 text-left font-medium">
                    {row.label}
                  </th>
                  {days.map((day) => {
                    const cell = weekJobs.filter((job) => {
                      const owner = by === 'driver' ? job.driver.id : job.vehicle.id;
                      return owner === row.id && jobTouchesDay(job, day);
                    });
                    return (
                      <td key={day} className="border border-line p-2 align-top">
                        {cell.map((job) => (
                          <p key={job.id}>
                            <Link href={`/jobs/${job.id}`} className="text-accent underline">
                              {job.purpose}
                            </Link>
                            {job.cancelled ? ` · ${t('Cancelled')}` : ''}
                            <span className="block text-muted">
                              {formatColombo(job.planned_start)} – {formatColombo(job.planned_end)}
                            </span>
                          </p>
                        ))}
                      </td>
                    );
                  })}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      <DriverLeave drivers={drivers} />
    </main>
  );
}
