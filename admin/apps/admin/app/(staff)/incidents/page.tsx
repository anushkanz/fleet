import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import { claimStatusLabel, fineStatusLabel, type Incident } from '@/lib/incidents';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { IncidentForm } from './incident-form';

type DriverOption = { id: string; name: string; cancelled: boolean };

export default async function IncidentsPage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/incidents')) notFound();

  const api = await staffApi();
  const [{ vehicles }, { drivers }, { items: suppliers }, { incidents }] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ drivers: DriverOption[] }>('GET', '/drivers'),
    api<{ items: ListItem[] }>('GET', '/lists/suppliers'),
    api<{ incidents: Incident[] }>('GET', '/incidents'),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Incidents')} screen="/incidents" />
      <p className="text-muted">
        {t(
          'Record an incident with the date, vehicle, driver, place, description, police station and files. An incident can have a fine, a claim, both, or neither.',
        )}
      </p>
      <IncidentForm
        vehicles={vehicles}
        drivers={drivers}
        suppliers={suppliers}
        today={colomboToday()}
      />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Saved incidents')}</h2>
        {incidents.length === 0 ? (
          <p className="text-muted">{t('No incidents yet.')}</p>
        ) : (
          <ul className="grid gap-2">
            {incidents.map((incident) => (
              <li key={incident.id}>
                <Link href={`/incidents/${incident.id}`} className="text-accent underline">
                  {incident.date} · {incident.vehicle.registration_number} · {incident.driver.name}{' '}
                  · {incident.place}
                </Link>
                {incident.fine ? ` · ${t(fineStatusLabel(incident.fine.status))}` : ''}
                {incident.claim ? ` · ${t(claimStatusLabel(incident.claim.status))}` : ''}
                {incident.cancelled ? ` · ${t('Cancelled')}` : ''}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
