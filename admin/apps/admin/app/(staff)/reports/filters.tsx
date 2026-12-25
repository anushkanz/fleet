import { getTranslator } from '@/lib/i18n';
import { Button, Field } from '@fleet/ui';
import type { ReportLookups, ReportPeriod } from '@/lib/reports';

export async function ReportFilters({
  action,
  period,
  lookups,
  vehicle,
  group,
  driver,
  chart,
  hideVehicle = false,
}: {
  action: string;
  period: ReportPeriod;
  lookups: ReportLookups;
  vehicle?: string;
  group?: string;
  driver?: string;
  chart?: string;
  hideVehicle?: boolean;
}) {
  const t = await getTranslator();
  return (
    <form action={action} method="get" className="grid max-w-xl gap-4">
      {(chart === 'column' || chart === 'pie') && (
        <input type="hidden" name="chart" value={chart} />
      )}
      <Field label={t('From')} name="from" type="date" defaultValue={period.from} required />
      <Field label={t('To')} name="to" type="date" defaultValue={period.to} required />
      {!hideVehicle && (
        <div className="grid gap-1">
          <label htmlFor="report-vehicle" className="font-medium">
            {t('Vehicle')}
          </label>
          <select
            id="report-vehicle"
            name="vehicle"
            defaultValue={vehicle ?? ''}
            className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
          >
            <option value="">{t('All vehicles')}</option>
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
          {t('Group')}
        </label>
        <select
          id="report-group"
          name="group"
          defaultValue={group ?? ''}
          className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
        >
          <option value="">{t('All groups')}</option>
          {lookups.groups.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>
      </div>
      <div className="grid gap-1">
        <label htmlFor="report-driver" className="font-medium">
          {t('Driver')}
        </label>
        <select
          id="report-driver"
          name="driver"
          defaultValue={driver ?? ''}
          className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
        >
          <option value="">{t('All drivers')}</option>
          {lookups.drivers.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>
      </div>
      <p className="text-sm text-muted">
        {t(
          'A driver filter applies to trip figures. Fuel and expense figures use the vehicle, group and period.',
        )}
      </p>
      <Button type="submit">{t('Show report')}</Button>
    </form>
  );
}
