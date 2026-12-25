import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { documentTypeLabel } from '@/lib/documents';
import { missingInvoices, type Expense } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';
import { partKindLabel, partStatusLabel } from '@/lib/parts';
import { serviceStatusLabel } from '@/lib/services';
import { todaysJobs, vehiclesUnderRepair, type Reminders } from '@/lib/home';
import { colomboToday, formatColombo, type Job } from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { roleLabel } from '@/lib/roles';
import { readUser } from '@/lib/session';
import type { Vehicle } from '@/lib/vehicles';
import { ScreenHeading } from '../screen-heading';

export default async function HomePage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (user.role === 'senior_manager') redirect('/reports');

  const api = await staffApi();
  const today = colomboToday();
  const canReadFleet = user.role === 'transport_manager' || user.role === 'clerk';

  const jobs = canReadFleet ? (await api<{ jobs: Job[] }>('GET', '/jobs')).jobs : [];
  const expenses = canReadFleet
    ? (await api<{ expenses: Expense[] }>('GET', '/expenses')).expenses
    : [];
  const vehicles = canReadFleet
    ? (await api<{ vehicles: Vehicle[] }>('GET', '/vehicles')).vehicles
    : [];
  const reminders = canReadFleet
    ? (await api<{ reminders: Reminders }>('GET', '/reminders')).reminders
    : { documents: [], licences: [], services: [], parts: [] };

  const todayJobs = todaysJobs(jobs, today);
  const missing = missingInvoices(expenses);
  const underRepair = vehiclesUnderRepair(vehicles);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Home')} screen="/" />
      <p className="text-muted">{`${t('Signed in as')} ${user.name}, ${t(roleLabel(user.role))}.`}</p>
      {canReadFleet ? (
        <>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t("Today's jobs")}</h2>
            {todayJobs.length === 0 ? (
              <p className="text-muted">{t('No jobs today.')}</p>
            ) : (
              <ul className="grid gap-2">
                {todayJobs.map((job) => (
                  <li key={job.id}>
                    {canOpen(user.role, '/jobs') ? (
                      <Link href={`/jobs/${job.id}`} className="text-accent underline">
                        {formatColombo(job.planned_start)} · {job.vehicle.registration_number} ·{' '}
                        {job.purpose}
                      </Link>
                    ) : (
                      <span>
                        {formatColombo(job.planned_start)} · {job.vehicle.registration_number} ·{' '}
                        {job.purpose}
                      </span>
                    )}
                  </li>
                ))}
              </ul>
            )}
          </section>
          {user.role === 'transport_manager' ? (
            <section className="grid gap-3">
              <h2 className="text-lg font-medium">{t('Reminders')}</h2>
              {reminders.documents.length === 0 &&
              reminders.licences.length === 0 &&
              reminders.services.length === 0 &&
              reminders.parts.length === 0 ? (
                <p className="text-muted">
                  {t('No documents, licences, services or tyres need attention.')}
                </p>
              ) : (
                <ul className="grid gap-2">
                  {reminders.documents.map((document) => (
                    <li key={`${document.vehicle}-${document.type}-${document.expires_on}`}>
                      {document.vehicle} · {t(documentTypeLabel(document.type))} ·{' '}
                      {document.expires_on} · {document.days} {t('days')}
                    </li>
                  ))}
                  {reminders.licences.map((licence) => (
                    <li key={`${licence.driver}-${licence.expires_on}`}>
                      {licence.driver} · {t('Licence')} · {licence.expires_on} · {licence.days}{' '}
                      {t('days')}
                    </li>
                  ))}
                  {reminders.services.map((service) => (
                    <li key={`${service.vehicle}-${service.plan}-${service.due_on}`}>
                      {service.vehicle} · {service.plan} · {service.due_on} · {service.due_mileage}{' '}
                      {t('km')} · {t(serviceStatusLabel(service.status))}
                    </li>
                  ))}
                  {reminders.parts.map((part) => (
                    <li key={`${part.vehicle}-${part.kind}-${part.position}-${part.end_on}`}>
                      {part.vehicle} · {t(partKindLabel(part.kind))} · {part.position} ·{' '}
                      {part.end_on} · {part.end_mileage} {t('km')} ·{' '}
                      {t(partStatusLabel(part.status))}
                    </li>
                  ))}
                </ul>
              )}
            </section>
          ) : (
            <>
              <section className="grid gap-3">
                <h2 className="text-lg font-medium">{t('Services')}</h2>
                {reminders.services.length === 0 ? (
                  <p className="text-muted">{t('No services need attention.')}</p>
                ) : (
                  <ul className="grid gap-2">
                    {reminders.services.map((service) => (
                      <li key={`${service.vehicle}-${service.plan}-${service.due_on}`}>
                        {service.vehicle} · {service.plan} · {service.due_on} ·{' '}
                        {service.due_mileage} {t('km')} · {t(serviceStatusLabel(service.status))}
                      </li>
                    ))}
                  </ul>
                )}
              </section>
              <section className="grid gap-3">
                <h2 className="text-lg font-medium">{t('Tyres and batteries')}</h2>
                {reminders.parts.length === 0 ? (
                  <p className="text-muted">{t('No tyres or batteries need attention.')}</p>
                ) : (
                  <ul className="grid gap-2">
                    {reminders.parts.map((part) => (
                      <li key={`${part.vehicle}-${part.kind}-${part.position}-${part.end_on}`}>
                        {part.vehicle} · {t(partKindLabel(part.kind))} · {part.position} ·{' '}
                        {part.end_on} · {part.end_mileage} {t('km')} ·{' '}
                        {t(partStatusLabel(part.status))}
                      </li>
                    ))}
                  </ul>
                )}
              </section>
            </>
          )}
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Missing invoices')}</h2>
            {missing.length === 0 ? (
              <p className="text-muted">{t('No missing invoices.')}</p>
            ) : (
              <ul className="grid gap-2">
                {missing.map((expense) => (
                  <li key={expense.id}>
                    <Link href={`/expenses/${expense.id}`} className="text-accent underline">
                      {expense.date} · {expense.vehicle.registration_number} · {expense.description}{' '}
                      · LKR {formatCostLkr(expense.amount)}
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </section>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Vehicles under repair')}</h2>
            {underRepair.length === 0 ? (
              <p className="text-muted">{t('No vehicles under repair.')}</p>
            ) : (
              <ul className="grid gap-2">
                {underRepair.map((vehicle) => (
                  <li key={vehicle.id}>
                    {canOpen(user.role, '/vehicles') ? (
                      <Link href={`/vehicles/${vehicle.id}`} className="text-accent underline">
                        {vehicle.registration_number}
                      </Link>
                    ) : (
                      <span>{vehicle.registration_number}</span>
                    )}
                  </li>
                ))}
              </ul>
            )}
          </section>
        </>
      ) : null}
    </main>
  );
}
