'use client';

import { Button, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createVehicleAction } from '@/app/actions/vehicles';
import type { ListItem } from '@/lib/lists';
import { VehicleFields } from './vehicle-fields';

export function CreateVehicleForm({
  types,
  groups,
  fuels,
}: {
  types: ListItem[];
  groups: ListItem[];
  fuels: ListItem[];
}) {
  const [error, action, pending] = useActionState(createVehicleAction, null);

  return (
    <form action={action} className="grid max-w-md gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <VehicleFields types={types} groups={groups} fuels={fuels} />
      <Button type="submit" busy={pending}>
        Create vehicle
      </Button>
    </form>
  );
}
