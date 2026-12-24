import { ApiError } from '@fleet/api-client';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Notice } from '@fleet/ui';
import { staffApi } from '@/lib/api';
import type { ListItem } from '@/lib/lists';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { statusLabel, type Vehicle } from '@/lib/vehicles';
import { CancelVehicleForm } from '../cancel-form';
import { EditVehicleForm } from '../edit-form';
import { ScreenHeading } from '../../../screen-heading';

const doneMessages: Record<string, string> = {
  created: 'Vehicle created.',
  updated: 'Vehicle updated.',
  cancelled: 'Vehicle cancelled.',
};

export default async function VehiclePage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ done?: string; tab?: string }>;
}) {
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

  const [types, groups, fuels] = await Promise.all([
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-types'),
    api<{ items: ListItem[] }>('GET', '/lists/vehicle-groups'),
    api<{ items: ListItem[] }>('GET', '/lists/fuel-types'),
  ]);

  return (
    <main className="grid gap-6">
      <div>
        <ScreenHeading title={vehicle.registration_number} screen="/vehicles/{id}" />
        <p className="text-muted">
          {statusLabel(vehicle.status)}
          {vehicle.cancelled ? ' · Cancelled' : ''}
        </p>
      </div>
      {done && doneMessages[done] && <Notice look="success">{doneMessages[done]}</Notice>}
      <nav aria-label="Vehicle" className="flex flex-wrap gap-2">
        <Link
          href={`/vehicles/${vehicle.id}`}
          className={`rounded-control px-3 py-2 ${selected === 'details' ? 'bg-accent text-accent-ink' : 'hover:bg-surface'}`}
        >
          Details
        </Link>
        <Link
          href={`/vehicles/${vehicle.id}?tab=documents`}
          className={`rounded-control px-3 py-2 ${selected === 'documents' ? 'bg-accent text-accent-ink' : 'hover:bg-surface'}`}
        >
          Documents
        </Link>
      </nav>
      {selected === 'documents' ? (
        <p className="text-muted">Documents will be added in a later issue.</p>
      ) : (
        <section className="grid gap-6">
          <dl className="grid gap-2 text-sm">
            <div>
              <dt className="text-muted">Type</dt>
              <dd>{vehicle.vehicle_type.name}</dd>
            </div>
            <div>
              <dt className="text-muted">Group</dt>
              <dd>{vehicle.vehicle_group.name}</dd>
            </div>
            <div>
              <dt className="text-muted">Fuel type</dt>
              <dd>{vehicle.fuel_type.name}</dd>
            </div>
            <div>
              <dt className="text-muted">Ownership</dt>
              <dd>{vehicle.ownership}</dd>
            </div>
            <div>
              <dt className="text-muted">Tank size</dt>
              <dd>{vehicle.tank_size} litres</dd>
            </div>
            <div>
              <dt className="text-muted">Current mileage</dt>
              <dd>{vehicle.current_mileage} km</dd>
            </div>
          </dl>
          {vehicle.cancelled ? (
            <Notice look="warning">
              This vehicle is cancelled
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
          Back to vehicles
        </Link>
      </p>
    </main>
  );
}
