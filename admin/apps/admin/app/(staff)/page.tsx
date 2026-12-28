import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { documentTypeLabel } from '@/lib/documents';
import { missingInvoices, type Expense } from '@/lib/expenses';
import { formatCostLkr } from '@/lib/fuel';
import { partKindLabel, partStatusLabel } from '@/lib/parts';
import { serviceStatusLabel } from '@/lib/services';
import {
  statusCounts,
  todaysJobs,
  vehicleBoardRows,
  vehiclesUnderRepair,
  type VehicleBoardRow,
  type Reminders,
} from '@/lib/home';
import { colomboToday, formatColombo, type Job } from '@/lib/jobs';
import { canOpen } from '@/lib/menu';
import { roleLabel } from '@/lib/roles';
import { readUser } from '@/lib/session';
import { statusLabel, vehicleStatuses, type Vehicle, type VehicleStatus } from '@/lib/vehicles';
import { ScreenHeading } from '../screen-heading';

function statusChipClass(status: VehicleStatus): string {
  if (status === 'under_repair') return 'bg-warning-surface text-warning';
  if (status === 'in_use') return 'bg-success-surface text-success';
  if (status === 'disposed') return 'bg-canvas text-muted';
  return 'bg-canvas text-ink';
}

function serviceChipClass(row: VehicleBoardRow): string {
  if (row.service_status === 'overdue') return 'bg-danger-surface text-danger';
  if (row.service_blocked || row.service_status === 'due' || row.service_status === 'warning') {
    return 'bg-warning-surface text-warning';
  }
  return 'bg-success-surface text-success';
}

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
  const counts = statusCounts(vehicles);
  const board = vehicleBoardRows(vehicles);
  const canOpenVehicles = canOpen(user.role, '/vehicles');
  const canOpenJobs = canOpen(user.role, '/jobs');

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Home')} screen="/" />
      <p className="text-muted">{`${t('Signed in as')} ${user.name}, ${t(roleLabel(user.role))}.`}</p>
      {canReadFleet ? (
        <>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Fleet status')}</h2>
            <ul className="grid grid-cols-2 gap-3 md:grid-cols-4">
              {vehicleStatuses.map((item) => {
                const body = (
                  <>
                    <p className="text-sm text-muted">{t(item.label)}</p>
                    <p className="text-2xl font-semibold">{counts[item.value]}</p>
                  </>
                );
                return (
                  <li key={item.value}>
                    {canOpenVehicles ? (
                      <Link
                        href={`/vehicles?status=${item.value}`}
                        className="grid min-h-11 gap-1 rounded-control border border-line bg-surface p-4"
                      >
                        {body}
                      </Link>
                    ) : (
                      <div className="grid gap-1 rounded-control border border-line bg-surface p-4">
                        {body}
                      </div>
                    )}
                  </li>
                );
              })}
            </ul>
          </section>
          <div className="grid min-w-0 gap-6 lg:grid-cols-2">
            <section className="grid min-w-0 gap-3">
              <h2 className="text-lg font-medium">{t('Vehicles')}</h2>
              {board.length === 0 ? (
                <p className="text-muted">{t('No vehicles.')}</p>
              ) : (
                <div className="overflow-x-auto rounded-control border border-line bg-surface">
                  <ul className="grid min-w-[28rem] divide-y divide-line">
                    <li className="hidden grid-cols-5 gap-2 px-4 py-2 text-sm text-muted md:grid">
                      <span>{t('Registration')}</span>
                      <span>{t('Group')}</span>
                      <span>{t('Status')}</span>
                      <span>{t('Current mileage')}</span>
                      <span>{t('Service')}</span>
                    </li>
                    {board.map((row) => {
                      const cells = (
                        <>
                          <span className="font-medium">{row.registration_number}</span>
                          <span>{row.group}</span>
                          <span>
                            <span
                              className={`inline-flex rounded-control px-2 py-0.5 text-sm ${statusChipClass(row.status)}`}
                            >
                              {t(statusLabel(row.status))}
                            </span>
                          </span>
                          <span>
                            {row.current_mileage} {t('km')}
                          </span>
                          <span className="grid gap-1">
                            <span
                              className={`inline-flex w-fit rounded-control px-2 py-0.5 text-sm ${serviceChipClass(row)}`}
                            >
                              {t(serviceStatusLabel(row.service_status))}
                            </span>
                            {row.service_blocked ? (
                              <span className="text-sm text-warning">
                                {t('This vehicle is past the service grace period.')}
                              </span>
                            ) : null}
                          </span>
                        </>
                      );
                      return (
                        <li key={row.id}>
                          {canOpenVehicles ? (
                            <Link
                              href={`/vehicles/${row.id}`}
                              className="grid grid-cols-2 gap-2 px-4 py-3 text-sm md:grid-cols-5"
                            >
                              {cells}
                            </Link>
                          ) : (
                            <div className="grid grid-cols-2 gap-2 px-4 py-3 text-sm md:grid-cols-5">
                              {cells}
                            </div>
                          )}
                        </li>
                      );
                    })}
                  </ul>
                </div>
              )}
            </section>
            <div className="grid min-w-0 gap-6">
              <section className="grid gap-3">
                <h2 className="text-lg font-medium">{t("Today's jobs")}</h2>
                {todayJobs.length === 0 ? (
                  <p className="text-muted">{t('No jobs today.')}</p>
                ) : (
                  <ul className="grid gap-3">
                    {todayJobs.map((job) => {
                      const body = (
                        <>
                          <p className="font-medium">{formatColombo(job.planned_start)}</p>
                          <p>
                            {job.vehicle.registration_number} · {job.purpose}
                          </p>
                          <p className="text-sm text-muted">
                            {job.destination} · {job.driver.name}
                          </p>
                        </>
                      );
                      return (
                        <li key={job.id}>
                          {canOpenJobs ? (
                            <Link
                              href={`/jobs/${job.id}`}
                              className="grid gap-1 rounded-control border border-line bg-surface p-4"
                            >
                              {body}
                            </Link>
                          ) : (
                            <div className="grid gap-1 rounded-control border border-line bg-surface p-4">
                              {body}
                            </div>
                          )}
                        </li>
                      );
                    })}
                  </ul>
                )}
              </section>
              <section className="grid gap-3">
                <h2 className="text-lg font-medium">{t('Missing invoices')}</h2>
                {missing.length === 0 ? (
                  <p className="text-muted">{t('No missing invoices.')}</p>
                ) : (
                  <ul className="grid gap-3">
                    {missing.map((expense) => (
                      <li key={expense.id}>
                        <Link
                          href={`/expenses/${expense.id}`}
                          className="grid gap-1 rounded-control border border-line bg-surface p-4"
                        >
                          <p className="font-medium">{expense.date}</p>
                          <p>
                            {expense.vehicle.registration_number} · {expense.description}
                          </p>
                          <p className="text-sm text-muted">LKR {formatCostLkr(expense.amount)}</p>
                        </Link>
                      </li>
                    ))}
                  </ul>
                )}
              </section>
            </div>
          </div>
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
                <ul className="grid gap-3">
                  {reminders.documents.map((document) => (
                    <li
                      key={`${document.vehicle}-${document.type}-${document.expires_on}`}
                      className="rounded-control border border-line bg-surface p-4"
                    >
                      {document.vehicle} · {t(documentTypeLabel(document.type))} ·{' '}
                      {document.expires_on} · {document.days} {t('days')}
                    </li>
                  ))}
                  {reminders.licences.map((licence) => (
                    <li
                      key={`${licence.driver}-${licence.expires_on}`}
                      className="rounded-control border border-line bg-surface p-4"
                    >
                      {licence.driver} · {t('Licence')} · {licence.expires_on} · {licence.days}{' '}
                      {t('days')}
                    </li>
                  ))}
                  {reminders.services.map((service) => (
                    <li
                      key={`${service.vehicle}-${service.plan}-${service.due_on}`}
                      className="rounded-control border border-line bg-surface p-4"
                    >
                      {service.vehicle} · {service.plan} · {service.due_on} · {service.due_mileage}{' '}
                      {t('km')} · {t(serviceStatusLabel(service.status))}
                    </li>
                  ))}
                  {reminders.parts.map((part) => (
                    <li
                      key={`${part.vehicle}-${part.kind}-${part.position}-${part.end_on}`}
                      className="rounded-control border border-line bg-surface p-4"
                    >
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
                  <ul className="grid gap-3">
                    {reminders.services.map((service) => (
                      <li
                        key={`${service.vehicle}-${service.plan}-${service.due_on}`}
                        className="rounded-control border border-line bg-surface p-4"
                      >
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
                  <ul className="grid gap-3">
                    {reminders.parts.map((part) => (
                      <li
                        key={`${part.vehicle}-${part.kind}-${part.position}-${part.end_on}`}
                        className="rounded-control border border-line bg-surface p-4"
                      >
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
            <h2 className="text-lg font-medium">{t('Vehicles under repair')}</h2>
            {underRepair.length === 0 ? (
              <p className="text-muted">{t('No vehicles under repair.')}</p>
            ) : (
              <ul className="grid gap-3">
                {underRepair.map((vehicle) => (
                  <li
                    key={vehicle.id}
                    className="rounded-control border border-line bg-surface p-4"
                  >
                    {canOpenVehicles ? (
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
