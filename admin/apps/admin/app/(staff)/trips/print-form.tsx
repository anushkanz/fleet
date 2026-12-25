import { getTranslator } from '@/lib/i18n';
import { Button } from '@fleet/ui';
import type { Vehicle } from '@/lib/vehicles';

export async function PrintForm({ vehicles, today }: { vehicles: Vehicle[]; today: string }) {
  const t = await getTranslator();
  return (
    <form method="get" action="/trips/print" className="grid max-w-md gap-2">
      <h2 className="text-lg font-medium">{t('Print paper book')}</h2>
      <p className="text-sm text-muted">
        {t('Choose one vehicle and a date range. The PDF lists the trips, then the fuel fills.')}
      </p>
      <label htmlFor="print-vehicle" className="font-medium">
        {t('Print vehicle')}
      </label>
      <select
        id="print-vehicle"
        name="vehicle"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a vehicle')}</option>
        {vehicles
          .filter((entry) => !entry.cancelled)
          .map((entry) => (
            <option key={entry.id} value={entry.id}>
              {entry.registration_number}
            </option>
          ))}
      </select>
      <label htmlFor="print-from" className="font-medium">
        {t('From')}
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
        {t('To')}
      </label>
      <input
        id="print-to"
        name="to"
        type="date"
        required
        defaultValue={today}
        className="min-h-11 rounded-control border border-line bg-surface px-3"
      />
      <Button type="submit">{t('Print PDF')}</Button>
    </form>
  );
}
