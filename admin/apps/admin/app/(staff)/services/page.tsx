import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { colomboToday } from '@/lib/jobs';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import {
  serviceStatusLabel,
  type ServicePlan,
  type ServiceRecord,
  type ServiceTypePlan,
} from '@/lib/services';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../../screen-heading';
import { CancelPlanForm, CancelTypePlanForm } from './cancel-forms';
import { PlanForm } from './plan-form';
import { RecordForm } from './record-form';
import { TypePlanForm } from './type-plan-form';

const doneMessages: Record<string, string> = {
  type: 'Default plan saved.',
  'type-cancelled': 'Default plan cancelled.',
  plan: 'Vehicle plan saved.',
  'plan-cancelled': 'Vehicle plan cancelled.',
};

export default async function ServicesPage({
  searchParams,
}: {
  searchParams: Promise<{ done?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/services')) notFound();

  const { done } = await searchParams;
  const api = await staffApi();
  const [
    { vehicles },
    { items: types },
    { service_type_plans },
    { service_plans },
    { service_records },
  ] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-types'),
    api<{ service_type_plans: ServiceTypePlan[] }>('GET', '/service-type-plans'),
    api<{ service_plans: ServicePlan[] }>('GET', '/service-plans'),
    api<{ service_records: ServiceRecord[] }>('GET', '/service-records'),
  ]);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Services')} screen="/services" />
      <p className="text-muted">
        {t(
          'Set a default plan by vehicle type or a plan on a vehicle. Record a completed service. A service is due when mileage or date comes first.',
        )}
      </p>
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      {types.length === 0 ? (
        <Notice look="warning">{t('An administrator needs to add a vehicle type first.')}</Notice>
      ) : (
        <TypePlanForm types={types} />
      )}
      <PlanForm vehicles={vehicles} today={colomboToday()} />
      <RecordForm plans={service_plans} today={colomboToday()} />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Default plans')}</h2>
        {service_type_plans.length === 0 ? (
          <p className="text-muted">{t('No default plans yet.')}</p>
        ) : (
          <ul className="grid gap-4">
            {service_type_plans.map((plan) => (
              <li key={plan.id} className="grid gap-2">
                <p>
                  {plan.vehicle_type.name} · {plan.name} · {plan.interval_km} {t('km')} ·{' '}
                  {plan.interval_months} {t('months')}
                  {plan.cancelled ? ` · ${t('Cancelled')}` : ''}
                </p>
                {!plan.cancelled && <CancelTypePlanForm id={plan.id} />}
              </li>
            ))}
          </ul>
        )}
      </section>
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Vehicle plans')}</h2>
        {service_plans.length === 0 ? (
          <p className="text-muted">{t('No vehicle plans yet.')}</p>
        ) : (
          <ul className="grid gap-4">
            {service_plans.map((plan) => (
              <li key={plan.id} className="grid gap-2">
                <p>
                  {plan.vehicle.registration_number} · {plan.name} · {t('Due')} {plan.due_on} ·{' '}
                  {plan.due_mileage} {t('km')} · {t(serviceStatusLabel(plan.status))}
                  {plan.cancelled ? ` · ${t('Cancelled')}` : ''}
                </p>
                {!plan.cancelled && <CancelPlanForm id={plan.id} />}
              </li>
            ))}
          </ul>
        )}
      </section>
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">{t('Service records')}</h2>
        {service_records.length === 0 ? (
          <p className="text-muted">{t('No service records yet.')}</p>
        ) : (
          <ul className="grid gap-2">
            {service_records.map((record) => (
              <li key={record.id}>
                <Link href={`/services/${record.id}`} className="text-accent underline">
                  {record.serviced_on} · {record.vehicle.registration_number} · {record.plan.name} ·{' '}
                  {record.work_done}
                </Link>
                {record.cancelled ? ` · ${t('Cancelled')}` : ''}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
