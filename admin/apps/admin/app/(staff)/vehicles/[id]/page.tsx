import { getTranslator } from '@/lib/i18n';
import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import { documentTypeLabel, expiryLabel, type VehicleDocument } from '@/lib/documents';
import type { FuelFill } from '@/lib/fuel';
import { fillsForVehicle } from '@/lib/fuel';
import { incidentsForVehicle, type Incident } from '@/lib/incidents';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { statusLabel, type Vehicle } from '@/lib/vehicles';
import { CancelVehicleForm } from '../cancel-form';
import { DocumentForm } from '../document-form';
import { EditVehicleForm } from '../edit-form';
import { OpenFileButton } from '../open-file-button';
import { RenewForm } from '../renew-form';
import { FuelList } from '../../fuel/fuel-list';
import { ScreenHeading } from '../../../screen-heading';

const doneMessages: Record<string, string> = {
  created: 'Vehicle created.',
  updated: 'Vehicle updated.',
  cancelled: 'Vehicle cancelled.',
  document: 'Document added.',
  renewed: 'Document renewed.',
};

export default async function VehiclePage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string; tab?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/vehicles')) notFound();

  const { id } = await params;
  const { done, tab } = await searchParams;
  const selected = tab === 'documents' ? 'documents' : 'details';
  const api = await staffApi();
  let vehicle: Vehicle;
  try {
    ({ vehicle } = await api<{ vehicle: Vehicle }>('GET', `/vehicles/${id}`));
  } catch (error) {
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) notFound();
    throw error;
  }

  const [types, groups, fuels, documents, fuel, incidentList] = await Promise.all([
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-types'),
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-groups'),
    api<{ items: ListItem[] }>('GET', '/lists/fuel-types'),
    api<{ documents: VehicleDocument[] }>('GET', `/vehicles/${id}/documents`),
    api<{ fuel: FuelFill[] }>('GET', '/fuel'),
    api<{ incidents: Incident[] }>('GET', `/incidents?vehicle=${vehicle.id}`),
  ]);
  const fills = fillsForVehicle(fuel.fuel, vehicle.id);
  const incidents = incidentsForVehicle(incidentList.incidents, vehicle.id);
  const currentDocuments = documents.documents.filter((document) => document.current);
  const previousDocuments = documents.documents.filter((document) => !document.current);

  return (
    <main className="grid gap-6">
      <div>
        <ScreenHeading title={vehicle.registration_number} screen="/vehicles/{id}" />
        <p className="text-muted">
          {t(statusLabel(vehicle.status))}
          {vehicle.cancelled ? ` · ${t('Cancelled')}` : ''}
        </p>
      </div>
      {done && doneMessages[done] && <Notice look="success">{t(doneMessages[done])}</Notice>}
      <nav aria-label={t('Vehicle')} className="flex flex-wrap gap-2">
        <Link
          href={`/vehicles/${vehicle.id}`}
          className={`rounded-control px-3 py-2 ${selected === 'details' ? 'bg-accent text-accent-ink' : 'hover:bg-surface'}`}
        >
          {t('Details')}
        </Link>
        <Link
          href={`/vehicles/${vehicle.id}?tab=documents`}
          className={`rounded-control px-3 py-2 ${selected === 'documents' ? 'bg-accent text-accent-ink' : 'hover:bg-surface'}`}
        >
          {t('Documents')}
        </Link>
      </nav>
      {selected === 'documents' ? (
        <section className="grid gap-6">
          {currentDocuments.length === 0 ? (
            <p className="text-muted">{t('No documents yet.')}</p>
          ) : (
            <ul className="grid gap-4">
              {currentDocuments.map((document) => (
                <li
                  key={document.id}
                  className="grid gap-3 rounded-control border border-line bg-surface p-4"
                >
                  <p className="font-medium">{t(documentTypeLabel(document.type))}</p>
                  <p className="text-sm">
                    {document.number} · {document.starts_on} {t('to')} {document.expires_on}
                  </p>
                  {document.expiry_status === 'ok' ? (
                    <p>{t(expiryLabel(document.expiry_status))}</p>
                  ) : (
                    <Notice look={document.expiry_status === 'expired' ? 'danger' : 'warning'}>
                      {t(expiryLabel(document.expiry_status))}
                    </Notice>
                  )}
                  <OpenFileButton fileId={document.file.id} />
                  {!vehicle.cancelled && (
                    <RenewForm vehicleId={vehicle.id} documentId={document.id} />
                  )}
                </li>
              ))}
            </ul>
          )}
          {previousDocuments.length > 0 && (
            <div className="grid gap-2">
              <h2 className="text-lg font-medium">{t('Previous documents')}</h2>
              <ul className="grid gap-2">
                {previousDocuments.map((document) => (
                  <li key={document.id} className="text-sm">
                    {t(documentTypeLabel(document.type))} · {document.number} · {document.starts_on}{' '}
                    to {document.expires_on}
                  </li>
                ))}
              </ul>
            </div>
          )}
          {!vehicle.cancelled && (
            <DocumentForm
              vehicleId={vehicle.id}
              usedTypes={currentDocuments.map((document) => document.type)}
            />
          )}
        </section>
      ) : (
        <section className="grid gap-6">
          <dl className="grid gap-2 text-sm">
            <div>
              <dt className="text-muted">{t('Type')}</dt>
              <dd>{vehicle.vehicle_type.name}</dd>
            </div>
            <div>
              <dt className="text-muted">{t('Group')}</dt>
              <dd>{vehicle.vehicle_group.name}</dd>
            </div>
            <div>
              <dt className="text-muted">{t('Fuel type')}</dt>
              <dd>{vehicle.fuel_type.name}</dd>
            </div>
            <div>
              <dt className="text-muted">{t('Ownership')}</dt>
              <dd>{vehicle.ownership}</dd>
            </div>
            <div>
              <dt className="text-muted">{t('Tank size')}</dt>
              <dd>
                {vehicle.tank_size} {t('litres')}
              </dd>
            </div>
            <div>
              <dt className="text-muted">{t('Current mileage')}</dt>
              <dd>{vehicle.current_mileage} km</dd>
            </div>
          </dl>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Fuel fills')}</h2>
            <FuelList fills={fills} empty={'No fuel fills for this vehicle.'} />
          </section>
          <section className="grid gap-3">
            <h2 className="text-lg font-medium">{t('Incidents')}</h2>
            {incidents.length === 0 ? (
              <p className="text-muted">{t('No incidents for this vehicle.')}</p>
            ) : (
              <ul className="grid gap-2">
                {incidents.map((incident) => (
                  <li key={incident.id}>
                    <Link href={`/incidents/${incident.id}`} className="text-accent underline">
                      {incident.date} · {incident.driver.name} · {incident.place}
                    </Link>
                    {incident.cancelled ? ` · ${t('Cancelled')}` : ''}
                  </li>
                ))}
              </ul>
            )}
          </section>
          {vehicle.cancelled ? (
            <Notice look="warning">
              {t('This vehicle is cancelled')}
              {vehicle.cancellation_reason ? `: ${vehicle.cancellation_reason}` : '.'}
            </Notice>
          ) : (
            <>
              <EditVehicleForm
                vehicle={vehicle}
                types={types.items}
                groups={groups.items}
                fuels={fuels.items}
              />
              <CancelVehicleForm id={vehicle.id} />
            </>
          )}
        </section>
      )}
      <p>
        <Link href="/vehicles" className="text-accent underline">
          {t('Back to vehicles')}
        </Link>
      </p>
    </main>
  );
}
