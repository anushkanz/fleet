import { Button, Field } from '@fleet/ui';
import type { ReportLookups, ReportPeriod } from '@/lib/reports';

export function ReportFilters({
  action,
  period,
  lookups,
  vehicle,
  group,
  driver,
  hideVehicle = false,
}: {
  action: string;
  period: ReportPeriod;
  lookups: ReportLookups;
  vehicle?: string;
  group?: string;
  driver?: string;
  hideVehicle?: boolean;
}) {
  return (
    <form action={action} method="get" className="grid max-w-xl gap-4">
      <Field label="From" name="from" type="date" defaultValue={period.from} required />
      <Field label="To" name="to" type="date" defaultValue={period.to} required />
      {!hideVehicle && (
        <div className="grid gap-1">
          <label htmlFor="report-vehicle" className="font-medium">
            Vehicle
          </label>
          <select
            id="report-vehicle"
            name="vehicle"
            defaultValue={vehicle ?? ''}
            className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
          >
            <option value="">All vehicles</option>
            {lookups.vehicles.map((item) => (
              <option key={item.id} value={item.id}>
                {item.registration_number}
              </option>
            ))}
          </select>
        </div>
      )}
      <div className="grid gap-1">
        <label htmlFor="report-group" className="font-medium">
          Group
        </label>
        <select
          id="report-group"
          name="group"
          defaultValue={group ?? ''}
          className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
        >
          <option value="">All groups</option>
          {lookups.groups.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>
      </div>
      <div className="grid gap-1">
        <label htmlFor="report-driver" className="font-medium">
          Driver
        </label>
        <select
          id="report-driver"
          name="driver"
          defaultValue={driver ?? ''}
          className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
        >
          <option value="">All drivers</option>
          {lookups.drivers.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>
      </div>
      <p className="text-sm text-muted">
        A driver filter applies to trip figures. Fuel and expense figures use the vehicle, group and
        period.
      </p>
      <Button type="submit">Show report</Button>
    </form>
  );
}
