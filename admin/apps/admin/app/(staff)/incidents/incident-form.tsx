'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Field, FileUpload, Notice } from '@fleet/ui';
import { useActionState, useState } from 'react';
import { createIncidentAction } from '@/app/actions/incidents';
import type { ListItem } from '@/lib/lists';
import type { Vehicle } from '@/lib/vehicles';

type DriverOption = { id: string; name: string; cancelled: boolean };

export function IncidentForm({
  vehicles,
  drivers,
  suppliers,
  today,
}: {
  vehicles: Vehicle[];
  drivers: DriverOption[];
  suppliers: ListItem[];
  today: string;
}) {
  const t = useT();
  const [error, formAction, pending] = useActionState(createIncidentAction, null);
  const [hasFine, setHasFine] = useState(false);
  const [issuedBy, setIssuedBy] = useState('police');

  return (
    <form action={formAction} className="grid max-w-xl gap-3">
      <h2 className="text-lg font-medium">{t('Record an incident')}</h2>
      {error && <Notice look="danger">{error}</Notice>}
      <label htmlFor="incident-vehicle" className="font-medium">
        {t('Vehicle')}
      </label>
      <select
        id="incident-vehicle"
        name="vehicle"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a vehicle')}</option>
        {vehicles
          .filter((vehicle) => !vehicle.cancelled)
          .map((vehicle) => (
            <option key={vehicle.id} value={vehicle.id}>
              {vehicle.registration_number}
            </option>
          ))}
      </select>
      <label htmlFor="incident-driver" className="font-medium">
        {t('Driver')}
      </label>
      <select
        id="incident-driver"
        name="driver"
        required
        className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
        defaultValue=""
      >
        <option value="">{t('Choose a driver')}</option>
        {drivers
          .filter((driver) => !driver.cancelled)
          .map((driver) => (
            <option key={driver.id} value={driver.id}>
              {driver.name}
            </option>
          ))}
      </select>
      <Field label={t('Date')} name="date" type="date" defaultValue={today} required />
      <Field label={t('Place')} name="place" required />
      <Field label={t('Description')} name="description" required />
      <Field label={t('Police station')} name="police_station" required />
      <FileUpload
        label={t('Incident file')}
        name="file"
        hint={t('PDF, JPG, PNG or HEIC, up to 20 MB.')}
      />
      <label className="flex min-h-11 items-center gap-2">
        <input
          type="checkbox"
          name="has_fine"
          checked={hasFine}
          onChange={(event) => setHasFine(event.target.checked)}
        />
        {t('This incident has a fine')}
      </label>
      {hasFine && (
        <>
          <Field label={t('Fine amount LKR')} name="amount" required />
          <label htmlFor="incident-issued-by" className="font-medium">
            {t('Issued by')}
          </label>
          <select
            id="incident-issued-by"
            name="issued_by"
            required
            className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
            value={issuedBy}
            onChange={(event) => setIssuedBy(event.target.value)}
          >
            <option value="police">{t('Police')}</option>
            <option value="court">{t('Court')}</option>
            <option value="other">{t('Other party')}</option>
          </select>
          {issuedBy === 'other' && (
            <>
              <label htmlFor="incident-supplier" className="font-medium">
                {t('Supplier')}
              </label>
              <select
                id="incident-supplier"
                name="supplier"
                className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
                defaultValue=""
              >
                <option value="">{t('Choose a supplier')}</option>
                {suppliers
                  .filter((supplier) => supplier.active)
                  .map((supplier) => (
                    <option key={supplier.id} value={supplier.id}>
                      {supplier.name}
                    </option>
                  ))}
              </select>
              <Field label={t('New supplier name')} name="supplier_name" />
            </>
          )}
          <FileUpload
            label={t('Photo of the fine')}
            name="photo"
            required
            hint={t('PDF, JPG, PNG or HEIC, up to 20 MB.')}
          />
        </>
      )}
      <label className="flex min-h-11 items-center gap-2">
        <input type="checkbox" name="has_claim" />
        {t('This incident has a claim')}
      </label>
      <Field label={t('Closed month reason')} name="reason" />
      <Button type="submit" busy={pending}>
        {t('Save incident')}
      </Button>
    </form>
  );
}
