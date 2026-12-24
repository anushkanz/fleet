'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { createJobAction, updateJobAction } from '@/app/actions/jobs';
import { driverNotes, optionLabel, toColomboInput, type Driver, type Job } from '@/lib/jobs';

type VehicleChoice = {
  id: string;
  registration_number: string;
  notes: string[];
};

export function JobForm({
  job,
  vehicles,
  drivers,
}: {
  job?: Job;
  vehicles: VehicleChoice[];
  drivers: Driver[];
}) {
  const action = job ? updateJobAction.bind(null, job.id) : createJobAction;
  const [state, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md min-w-0 gap-4">
      {state && (
        <Notice look={state.warnings.length > 0 ? 'warning' : 'danger'}>
          <p>{state.message}</p>
          {state.warnings.length > 0 && (
            <ul className="mt-2 list-disc pl-5">
              {state.warnings.map((warning) => (
                <li key={warning}>{warning}</li>
              ))}
            </ul>
          )}
        </Notice>
      )}
      <Field label="Purpose" name="purpose" required defaultValue={job?.purpose} />
      <Field label="Destination" name="destination" required defaultValue={job?.destination} />
      <Field
        label="Planned start"
        name="planned_start"
        type="datetime-local"
        required
        defaultValue={job ? toColomboInput(job.planned_start) : undefined}
        hint="Asia/Colombo"
      />
      <Field
        label="Planned end"
        name="planned_end"
        type="datetime-local"
        required
        defaultValue={job ? toColomboInput(job.planned_end) : undefined}
        hint="Asia/Colombo"
      />
      <div className="grid gap-1">
        <label htmlFor="vehicle" className="font-medium">
          Vehicle
        </label>
        <select
          id="vehicle"
          name="vehicle"
          required
          defaultValue={job?.vehicle.id ?? vehicles[0]?.id}
          className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        >
          {vehicles.map((vehicle) => (
            <option key={vehicle.id} value={vehicle.id}>
              {optionLabel(vehicle.registration_number, vehicle.notes)}
            </option>
          ))}
        </select>
      </div>
      {vehicles.some((vehicle) => vehicle.notes.length > 0) && (
        <ul className="grid min-w-0 gap-1 text-sm break-words text-muted">
          {vehicles
            .filter((vehicle) => vehicle.notes.some((note) => note.startsWith('This ')))
            .map((vehicle) => (
              <li key={vehicle.id}>
                {vehicle.registration_number}: {vehicle.notes.join(' ')}
              </li>
            ))}
        </ul>
      )}
      <div className="grid gap-1">
        <label htmlFor="driver" className="font-medium">
          Driver
        </label>
        <select
          id="driver"
          name="driver"
          required
          defaultValue={job?.driver.id ?? drivers[0]?.id}
          className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        >
          {drivers.map((driver) => (
            <option key={driver.id} value={driver.id}>
              {optionLabel(driver.name, driverNotes(driver))}
            </option>
          ))}
        </select>
      </div>
      {state && state.warnings.length > 0 && (
        <label className="flex items-start gap-2">
          <input type="checkbox" name="confirm_warnings" className="mt-1" />
          <span>I have read these warnings and still want to assign.</span>
        </label>
      )}
      <Button type="submit" busy={pending}>
        {job ? 'Save changes' : 'Assign job'}
      </Button>
    </form>
  );
}
