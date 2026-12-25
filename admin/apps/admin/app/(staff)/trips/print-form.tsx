import { Button } from '@fleet/ui';
import type { Vehicle } from '@/lib/vehicles';

export function PrintForm({ vehicles, today }: { vehicles: Vehicle[]; today: string }) {
  return (
    <form method="get" action="/trips/print" className="grid max-w-md gap-2">
      <h2 className="text-lg font-medium">Print paper book</h2>
      <p className="text-sm text-muted">
        Choose one vehicle and a date range. The PDF lists the trips, then the fuel fills.
      </p>
      <label htmlFor="print-vehicle" className="font-medium">
        Print vehicle
      </label>
      <select
        id="print-vehicle"
        name="vehicle"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">Choose a vehicle</option>
        {vehicles
          .filter((entry) => !entry.cancelled)
          .map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.registration_number}
            </option>
          ))}
      </select>
      <label htmlFor="print-from" className="font-medium">
        From
      </label>
      <input
        id="print-from"
        name="from"
        type="date"
        required
        defaultValue={today}
        className="min-h-11 rounded-control border border-line bg-surface px-3"
      />
      <label htmlFor="print-to" className="font-medium">
        To
      </label>
      <input
        id="print-to"
        name="to"
        type="date"
        required
        defaultValue={today}
        className="min-h-11 rounded-control border border-line bg-surface px-3"
      />
      <Button type="submit">Print PDF</Button>
    </form>
  );
}
