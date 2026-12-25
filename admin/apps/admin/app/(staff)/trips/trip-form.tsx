'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { updateTripAction } from '@/app/actions/trips';
import type { Job } from '@/lib/jobs';
import { mismatchReasons, tripUses, type Trip, type TripDriver } from '@/lib/trips';
import type { Vehicle } from '@/lib/vehicles';

export function TripForm({
  trip,
  vehicles,
  drivers,
  jobs,
}: {
  trip: Trip;
  vehicles: Vehicle[];
  drivers: TripDriver[];
  jobs: Job[];
}) {
  const action = updateTripAction.bind(null, trip.id);
  const [error, formAction, pending] = useActionState(action, null);

  return (
    <form action={formAction} className="grid max-w-md min-w-0 gap-4">
      {error && <Notice look="danger">{error}</Notice>}
      <Field label="Date" name="date" type="date" required defaultValue={trip.date} />
      <div className="grid gap-1">
        <label htmlFor="vehicle" className="font-medium">
          Vehicle
        </label>
        <select
          id="vehicle"
          name="vehicle"
          required
          defaultValue={trip.vehicle.id}
          className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        >
          {vehicles.map((vehicle) => (
            <option key={vehicle.id} value={vehicle.id}>
              {vehicle.registration_number}
            </option>
          ))}
        </select>
      </div>
      <div className="grid gap-1">
        <label htmlFor="driver" className="font-medium">
          Driver
        </label>
        <select
          id="driver"
          name="driver"
          required
          defaultValue={trip.driver.id}
          className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        >
          {drivers.map((driver) => (
            <option key={driver.id} value={driver.id}>
              {driver.name}
            </option>
          ))}
        </select>
      </div>
      <Field
        label="Start mileage"
        name="start_mileage"
        type="number"
        min={0}
        step={1}
        required
        defaultValue={trip.start_mileage}
      />
      <Field
        label="End mileage"
        name="end_mileage"
        type="number"
        min={0}
        step={1}
        required
        defaultValue={trip.end_mileage}
      />
      <Field label="Details" name="details" required defaultValue={trip.details} />
      <div className="grid gap-1">
        <label htmlFor="use" className="font-medium">
          Use
        </label>
        <select
          id="use"
          name="use"
          required
          defaultValue={trip.use}
          className="min-h-11 rounded-control border border-line bg-surface px-3"
        >
          {tripUses.map((item) => (
            <option key={item.value} value={item.value}>
              {item.label}
            </option>
          ))}
        </select>
      </div>
      <div className="grid gap-1">
        <label htmlFor="job" className="font-medium">
          Job
        </label>
        <select
          id="job"
          name="job"
          defaultValue={trip.job?.id ?? ''}
          className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        >
          <option value="">No job</option>
          {jobs
            .filter((job) => !job.cancelled)
            .map((job) => (
              <option key={job.id} value={job.id}>
                {job.purpose}
              </option>
            ))}
        </select>
      </div>
      <div className="grid gap-1">
        <label htmlFor="mismatch_reason" className="font-medium">
          Mismatch reason
        </label>
        <select
          id="mismatch_reason"
          name="mismatch_reason"
          defaultValue={trip.mismatch_reason ?? ''}
          className="min-h-11 rounded-control border border-line bg-surface px-3"
        >
          <option value="">None</option>
          {mismatchReasons.map((item) => (
            <option key={item.value} value={item.value}>
              {item.label}
            </option>
          ))}
        </select>
      </div>
      <input type="hidden" name="photo" value={trip.photo?.id ?? ''} />
      <Field
        label="Reason"
        name="reason"
        hint="Needed when the month is closed. Kept in the change history."
      />
      <Button type="submit" busy={pending}>
        Save changes
      </Button>
    </form>
  );
}
