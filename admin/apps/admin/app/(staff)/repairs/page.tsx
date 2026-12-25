import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import type { Repair } from '@/lib/repairs';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { RepairForm } from './repair-form';

export default async function RepairsPage() {
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/repairs')) notFound();

  const api = await staffApi();
  const [{ vehicles }, { items: garages }, { repairs }] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ items: ListItem[] }>('GET', '/lists/garages'),
    api<{ repairs: Repair[] }>('GET', '/repairs'),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title="Repairs" screen="/repairs" />
      <p className="text-muted">
        Open a repair to make the vehicle unavailable. Close it with an end date when the work is
        done.
      </p>
      {garages.length === 0 ? (
        <Notice look="warning">An administrator needs to add a garage first.</Notice>
      ) : (
        <RepairForm vehicles={vehicles} garages={garages} today={colomboToday()} />
      )}
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">Saved repairs</h2>
        {repairs.length === 0 ? (
          <p className="text-muted">No repairs yet.</p>
        ) : (
          <ul className="grid gap-2">
            {repairs.map((repair) => (
              <li key={repair.id}>
                <Link href={`/repairs/${repair.id}`} className="text-accent underline">
                  {repair.started_on} · {repair.vehicle.registration_number} · {repair.work_done}
                </Link>
                {repair.open ? ' · Open' : ''}
                {repair.closed ? ' · Closed' : ''}
                {repair.cancelled ? ' · Cancelled' : ''}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
