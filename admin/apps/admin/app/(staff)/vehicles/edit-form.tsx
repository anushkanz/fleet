'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { updateVehicleAction } from '@/app/actions/vehicles';
import type { ListItem } from '@/lib/lists';
import type { Vehicle } from '@/lib/vehicles';
import { VehicleFields } from './vehicle-fields';

export function EditVehicleForm({
  vehicle,
  types,
  groups,
  fuels,
}: {
  vehicle: Vehicle;
  types: ListItem[];
  groups: ListItem[];
  fuels: ListItem[];
}) {
  const t = useT();
  const action = updateVehicleAction.bind(null, vehicle.id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <VehicleFields vehicle={vehicle} types={types} groups={groups} fuels={fuels} />
      <Button type="submit" busy={pending}>
        {t('Save changes')}
      </Button>
    </form>
  );
}
