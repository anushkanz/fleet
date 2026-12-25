import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { partKindLabel, partStatusLabel, type VehiclePart } from '@/lib/parts';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { FitForm } from './fit-form';

export default async function TyresPage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/tyres')) notFound();

  const api = await staffApi();
  const [{ vehicles }, { vehicle_parts }] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ vehicle_parts: VehiclePart[] }>('GET', '/vehicle-parts'),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Tyres and batteries')} screen="/tyres" />
      <p className="text-muted">
        {t(
          'Record a fitted tyre or battery with the date, mileage, position and life. Life is km and months, whichever comes first.',
        )}
      </p>
      <FitForm vehicles={vehicles} today={colomboToday()} />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Fitted tyres and batteries')}</h2>
        {vehicle_parts.length === 0 ? (
          <p className="text-muted">{t('No tyres or batteries yet.')}</p>
        ) : (
          <ul className="grid gap-2">
            {vehicle_parts.map((part) => (
              <li key={part.id}>
                <Link href={`/tyres/${part.id}`} className="text-accent underline">
                  {part.vehicle.registration_number} · {t(partKindLabel(part.kind))} ·{' '}
                  {part.position} · {part.fitted_on} · {t(partStatusLabel(part.status))}
                </Link>
                {part.replaced ? ` · ${t('Replaced')}` : ''}
                {part.cancelled ? ` · ${t('Cancelled')}` : ''}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
