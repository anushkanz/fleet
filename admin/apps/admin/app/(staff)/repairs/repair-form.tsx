'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createRepairAction } from '@/app/actions/repairs';
import type { ListItem } from '@/lib/lists';
import type { Vehicle } from '@/lib/vehicles';

export function RepairForm({
  vehicles,
  garages,
  today,
}: {
  vehicles: Vehicle[];
  garages: ListItem[];
  today: string;
}) {
  const [error, formAction, pending] = useActionState(createRepairAction, null);

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">Open a repair</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="repair-vehicle" className="font-medium">
        Vehicle
      </label>
      <select
        id="repair-vehicle"
        name="vehicle"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">Choose a vehicle</option>
        {vehicles
          .filter((vehicle) => !vehicle.cancelled)
          .map((vehicle) => (
            <option key={vehicle.id} value={vehicle.id}>
              {vehicle.registration_number}
            </option>
          ))}
      </select>
      <label htmlFor="repair-garage" className="font-medium">
        Garage
      </label>
      <select
        id="repair-garage"
        name="garage"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">Choose a garage</option>
        {garages
          .filter((garage) => garage.active)
          .map((garage) => (
            <option key={garage.id} value={garage.id}>
              {garage.name}
            </option>
          ))}
      </select>
      <Field label="Start date" name="started_on" type="date" defaultValue={today} required />
      <Field label="Work done" name="work_done" required />
      <Field label="Parts" name="parts" required />
      <Button type="submit" busy={pending}>
        Open repair
      </Button>
    </form>
  );
}
