'use client';

import { useT } from '@/app/i18n-provider';

import { Button, Notice } from '@fleet/ui';
import { useRouter } from 'next/navigation';
import { useEffect, useMemo, useState, useSyncExternalStore } from 'react';
import { uploadFileAction } from '@/app/actions/files';
import { saveFuelFillAction } from '@/app/actions/fuel';
import { saveTripLineAction } from '@/app/actions/trips';
import { costCentsFromRupees, fuelMethods } from '@/lib/fuel';
import type { Job } from '@/lib/jobs';
import type { ListItem } from '@/lib/lists';
import {
  browserDraftStorage,
  readPaperBookDraft,
  writePaperBookDraft,
} from '@/lib/paper-book-draft';
import { sendTripLineOnceMore } from '@/lib/save-trip-line';
import {
  emptyTripLineFields,
  jobChoices,
  lastEndMileage,
  lineFuelIsComplete,
  lineHasFuelFill,
  lineIsComplete,
  mismatchReasons,
  needsMismatchReason,
  tripUses,
  type Trip,
  type TripDriver,
  type TripLine,
} from '@/lib/trips';
import type { Vehicle } from '@/lib/vehicles';

function emptySubscribe() {
  return () => {};
}

function newLine(start: number, date: string): TripLine {
  return {
    key: crypto.randomUUID(),
    date,
    driver: '',
    start_mileage: String(start),
    end_mileage: '',
    details: '',
    use: 'official',
    job: '',
    mismatch_reason: '',
    ...emptyTripLineFields(),
    problem: null,
    idempotencyKey: crypto.randomUUID(),
  };
}

export function PaperBook({
  userId,
  vehicle,
  vehicles,
  drivers,
  jobs,
  trips,
  suppliers,
  today,
}: {
  userId: number;
  vehicle: Vehicle | null;
  vehicles: Vehicle[];
  drivers: TripDriver[];
  jobs: Job[];
  trips: Trip[];
  suppliers: ListItem[];
  today: string;
}) {
  const t = useT();
  const router = useRouter();
  const filledStart = vehicle ? lastEndMileage(vehicle, trips) : 0;
  const [photoId, setPhotoId] = useState<string | null>(null);
  const [photoName, setPhotoName] = useState<string | null>(null);
  const [photoError, setPhotoError] = useState<string | null>(null);
  const [lines, setLines] = useState<TripLine[]>(() => [newLine(filledStart, today)]);
  const [draftReady, setDraftReady] = useState(false);
  const [saving, setSaving] = useState<string | null>(null);
  const [fuelNotice, setFuelNotice] = useState<string | null>(null);
  const [reason, setReason] = useState('');
  const isBrowser = useSyncExternalStore(
    emptySubscribe,
    () => true,
    () => false,
  );

  if (isBrowser && !draftReady) {
    setDraftReady(true);
    if (vehicle) {
      const stored = readPaperBookDraft(browserDraftStorage(), userId, vehicle.id);
      if (stored) setLines(stored);
    }
  }

  useEffect(() => {
    if (!draftReady || !vehicle) return;
    writePaperBookDraft(browserDraftStorage(), userId, vehicle.id, lines);
  }, [draftReady, lines, userId, vehicle]);
  const openJobs = useMemo(() => jobChoices(jobs), [jobs]);
  const openDrivers = drivers.filter((driver) => !driver.cancelled);

  function expectedStart(index: number): number {
    if (index === 0) return filledStart;
    const previous = lines[index - 1];
    const previousEnd = Number(previous?.end_mileage);
    return Number.isInteger(previousEnd) ? previousEnd : filledStart;
  }

  function updateLine(index: number, patch: Partial<TripLine>) {
    setLines((current) =>
      current.map((line, lineIndex) =>
        lineIndex === index ? { ...line, ...patch, problem: null } : line,
      ),
    );
  }

  async function attachPhoto(file: File | undefined) {
    if (!file) return;
    const form = new FormData();
    form.set('file', file);
    const uploaded = await uploadFileAction(form);
    if (typeof uploaded === 'string') {
      setPhotoError(uploaded);
      return;
    }
    setPhotoError(null);
    setPhotoId(uploaded.id);
    setPhotoName(uploaded.original_name);
  }

  async function saveLine(index: number) {
    const line = lines[index];
    if (!vehicle || !line) return;
    if (!lineIsComplete(line)) {
      setLines((current) =>
        current.map((entry, lineIndex) =>
          lineIndex === index ? { ...entry, problem: t('Fill every field on this line.') } : entry,
        ),
      );
      return;
    }
    if (
      needsMismatchReason(line.start_mileage, expectedStart(index)) &&
      line.mismatch_reason === ''
    ) {
      setLines((current) =>
        current.map((entry, lineIndex) =>
          lineIndex === index
            ? { ...entry, problem: t('Start mileage differs. Choose a mismatch reason.') }
            : entry,
        ),
      );
      return;
    }
    if (lineHasFuelFill(line) && !lineFuelIsComplete(line)) {
      setLines((current) =>
        current.map((entry, lineIndex) =>
          lineIndex === index
            ? {
                ...entry,
                problem: t(
                  'Fill fuel mileage, method and full tank. A card payment needs the last four digits. A coupon payment needs the coupon number or code.',
                ),
              }
            : entry,
        ),
      );
      return;
    }
    const costCents = lineHasFuelFill(line) ? costCentsFromRupees(line.cost) : null;
    if (lineHasFuelFill(line) && costCents === null) {
      setLines((current) =>
        current.map((entry, lineIndex) =>
          lineIndex === index
            ? { ...entry, problem: t('Enter the cost in LKR, with up to two decimal places.') }
            : entry,
        ),
      );
      return;
    }

    setSaving(line.key);
    setFuelNotice(null);
    let endMileage = Number(line.end_mileage);

    if (!line.tripSaved) {
      const result = await sendTripLineOnceMore(() =>
        saveTripLineAction({
          date: line.date,
          vehicle: vehicle.id,
          driver: line.driver,
          start_mileage: Number(line.start_mileage),
          end_mileage: Number(line.end_mileage),
          details: line.details.trim(),
          use: line.use,
          job: line.job,
          mismatch_reason: line.mismatch_reason,
          photo: photoId ?? undefined,
          reason,
          idempotencyKey: line.idempotencyKey,
        }),
      );

      if (!result.ok) {
        setSaving(null);
        setLines((current) =>
          current.map((entry, lineIndex) =>
            lineIndex === index ? { ...entry, problem: result.message } : entry,
          ),
        );
        return;
      }
      endMileage = result.trip.end_mileage;
      setLines((current) =>
        current.map((entry, lineIndex) =>
          lineIndex === index ? { ...entry, tripSaved: true, problem: null } : entry,
        ),
      );
    }

    if (lineHasFuelFill(line) && costCents !== null) {
      const fuelInput = {
        date: line.date,
        vehicle: vehicle.id,
        mileage: Number(line.fuel_mileage),
        litres: line.litres.trim(),
        cost: costCents,
        full_tank: line.full_tank === 'yes',
        method: line.method,
        card_last_four: line.card_last_four,
        coupon_code: line.coupon_code,
        supplier: line.supplier,
        supplier_name: line.supplier_name,
        reason,
      };
      const fuel = await saveFuelFillAction(fuelInput);
      if (!fuel.ok) {
        setSaving(null);
        setLines((current) =>
          current.map((entry, lineIndex) =>
            lineIndex === index
              ? {
                  ...entry,
                  tripSaved: true,
                  problem: `${t('The trip is saved.')} ${fuel.message}`,
                }
              : entry,
          ),
        );
        return;
      }
      if (fuel.fuel.warnings.length > 0) {
        setFuelNotice(fuel.fuel.warnings.map((warning) => t(warning.message)).join(' '));
      }
    }

    setSaving(null);
    setLines((current) => {
      const next = current.filter((_, lineIndex) => lineIndex !== index);
      return next.length === 0 ? [newLine(endMileage, today)] : next;
    });
    router.refresh();
  }

  return (
    <div className="grid min-w-0 gap-6">
      <form method="get" className="grid max-w-md gap-2">
        <label htmlFor="vehicle" className="font-medium">
          {t('Vehicle')}
        </label>
        <select
          id="vehicle"
          name="vehicle"
          defaultValue={vehicle?.id ?? ''}
          className="min-h-11 w-full max-w-full rounded-control border border-line bg-surface px-3"
          onChange={(event) => {
            event.currentTarget.form?.requestSubmit();
          }}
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
        <Button type="submit" look="secondary">
          {t('Use this vehicle')}
        </Button>
      </form>

      {vehicle && !draftReady && (
        <p className="text-sm text-muted">{t('Loading unsaved lines…')}</p>
      )}

      {vehicle && draftReady && (
        <>
          <p className="text-sm text-muted">
            {t('Start mileage fills with')} {filledStart} km
            {remainingHasTrips(trips, vehicle.id)
              ? t(', the last end mileage.')
              : t(', the vehicle current mileage.')}
          </p>
          <div className="grid max-w-md gap-2">
            <label htmlFor="page-photo" className="font-medium">
              {t('Photo of the page')}
            </label>
            <input
              id="page-photo"
              type="file"
              accept=".pdf,.jpg,.jpeg,.png,.heic,application/pdf,image/jpeg,image/png,image/heic"
              className="min-h-11 rounded-control border border-line bg-surface px-3 py-2"
              onChange={(event) => {
                void attachPhoto(event.currentTarget.files?.[0]);
              }}
            />
            <p className="text-sm text-muted">
              {t('The photo is kept as evidence on each trip saved from this page.')}
            </p>
            {photoName && (
              <p className="text-sm">
                {t('Attached:')} {photoName}
              </p>
            )}
            {photoError && <Notice look="danger">{photoError}</Notice>}
          </div>
          {fuelNotice && <Notice look="warning">{fuelNotice}</Notice>}
          <label htmlFor="closed-month-reason" className="font-medium">
            {t('Reason')}
          </label>
          <input
            id="closed-month-reason"
            value={reason}
            onChange={(event) => setReason(event.target.value)}
            className="min-h-11 max-w-md rounded-control border border-line bg-surface px-3"
          />
          <p className="text-sm text-muted">
            {t('Needed when the month is closed. Kept in the change history.')}
          </p>

          <div className="min-w-0 overflow-x-auto">
            <table className="min-w-full border-collapse text-sm">
              <thead>
                <tr>
                  {[
                    'Date',
                    'Driver',
                    'Start km',
                    'End km',
                    'Details',
                    'Use',
                    'Job',
                    'Litres',
                    'Cost LKR',
                    'Fuel km',
                    'Method',
                    'Full tank',
                    'Card last four',
                    'Coupon',
                    'Supplier',
                    'New supplier',
                    'Mismatch',
                    'Save',
                  ].map((heading) => (
                    <th key={heading} className="border border-line bg-surface p-2 text-left">
                      {t(heading)}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {lines.map((line, index) => (
                  <tr key={line.key} className={line.problem ? 'bg-canvas' : undefined}>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Date line')} ${index + 1}`}
                        type="date"
                        value={line.date}
                        onChange={(event) => updateLine(index, { date: event.target.value })}
                        className="min-h-11 w-full min-w-36 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <select
                        aria-label={`${t('Driver line')} ${index + 1}`}
                        value={line.driver}
                        onChange={(event) => updateLine(index, { driver: event.target.value })}
                        className="min-h-11 w-full min-w-36 rounded-control border border-line bg-surface px-2"
                      >
                        <option value="">{t('Choose a driver')}</option>
                        {openDrivers.map((driver) => (
                          <option key={driver.id} value={driver.id}>
                            {driver.name}
                          </option>
                        ))}
                      </select>
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Start km line')} ${index + 1}`}
                        type="number"
                        min={0}
                        step={1}
                        value={line.start_mileage}
                        onChange={(event) =>
                          updateLine(index, { start_mileage: event.target.value })
                        }
                        className="min-h-11 w-24 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('End km line')} ${index + 1}`}
                        type="number"
                        min={0}
                        step={1}
                        value={line.end_mileage}
                        onChange={(event) => updateLine(index, { end_mileage: event.target.value })}
                        className="min-h-11 w-24 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Details line')} ${index + 1}`}
                        value={line.details}
                        onChange={(event) => updateLine(index, { details: event.target.value })}
                        className="min-h-11 w-full min-w-36 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <select
                        aria-label={`${t('Use line')} ${index + 1}`}
                        value={line.use}
                        onChange={(event) =>
                          updateLine(index, { use: event.target.value as TripLine['use'] })
                        }
                        className="min-h-11 rounded-control border border-line bg-surface px-2"
                      >
                        {tripUses.map((item) => (
                          <option key={item.value} value={item.value}>
                            {t(item.label)}
                          </option>
                        ))}
                      </select>
                    </td>
                    <td className="border border-line p-2 align-top">
                      <select
                        aria-label={`${t('Job line')} ${index + 1}`}
                        value={line.job}
                        onChange={(event) => updateLine(index, { job: event.target.value })}
                        className="min-h-11 min-w-36 rounded-control border border-line bg-surface px-2"
                      >
                        <option value="">{t('No job')}</option>
                        {openJobs.map((job) => (
                          <option key={job.id} value={job.id}>
                            {job.purpose}
                          </option>
                        ))}
                      </select>
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Litres line')} ${index + 1}`}
                        inputMode="decimal"
                        value={line.litres}
                        onChange={(event) => updateLine(index, { litres: event.target.value })}
                        className="min-h-11 w-24 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Cost LKR line')} ${index + 1}`}
                        inputMode="decimal"
                        value={line.cost}
                        onChange={(event) => updateLine(index, { cost: event.target.value })}
                        className="min-h-11 w-28 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Fuel km line')} ${index + 1}`}
                        type="number"
                        min={0}
                        step={1}
                        value={line.fuel_mileage}
                        onChange={(event) =>
                          updateLine(index, { fuel_mileage: event.target.value })
                        }
                        className="min-h-11 w-24 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <select
                        aria-label={`${t('Method line')} ${index + 1}`}
                        value={line.method}
                        onChange={(event) =>
                          updateLine(index, {
                            method: event.target.value,
                            card_last_four:
                              event.target.value === 'card' ? line.card_last_four : '',
                            coupon_code: event.target.value === 'coupon' ? line.coupon_code : '',
                          })
                        }
                        className="min-h-11 min-w-28 rounded-control border border-line bg-surface px-2"
                      >
                        <option value="">{t('Choose')}</option>
                        {fuelMethods.map((item) => (
                          <option key={item.value} value={item.value}>
                            {t(item.label)}
                          </option>
                        ))}
                      </select>
                    </td>
                    <td className="border border-line p-2 align-top">
                      <select
                        aria-label={`${t('Full tank line')} ${index + 1}`}
                        value={line.full_tank}
                        onChange={(event) => updateLine(index, { full_tank: event.target.value })}
                        className="min-h-11 min-w-24 rounded-control border border-line bg-surface px-2"
                      >
                        <option value="">{t('Choose')}</option>
                        <option value="yes">{t('Yes')}</option>
                        <option value="no">{t('No')}</option>
                      </select>
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Card last four line')} ${index + 1}`}
                        inputMode="numeric"
                        maxLength={4}
                        value={line.card_last_four}
                        onChange={(event) =>
                          updateLine(index, { card_last_four: event.target.value })
                        }
                        className="min-h-11 w-20 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('Coupon line')} ${index + 1}`}
                        value={line.coupon_code}
                        onChange={(event) => updateLine(index, { coupon_code: event.target.value })}
                        className="min-h-11 w-28 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <select
                        aria-label={`${t('Supplier line')} ${index + 1}`}
                        value={line.supplier}
                        onChange={(event) => updateLine(index, { supplier: event.target.value })}
                        className="min-h-11 min-w-36 rounded-control border border-line bg-surface px-2"
                      >
                        <option value="">{t('Choose a supplier')}</option>
                        {suppliers
                          .filter((entry) => entry.active)
                          .map((entry) => (
                            <option key={entry.id} value={entry.id}>
                              {entry.name}
                            </option>
                          ))}
                      </select>
                    </td>
                    <td className="border border-line p-2 align-top">
                      <input
                        aria-label={`${t('New supplier line')} ${index + 1}`}
                        value={line.supplier_name}
                        onChange={(event) =>
                          updateLine(index, { supplier_name: event.target.value })
                        }
                        className="min-h-11 min-w-36 rounded-control border border-line bg-surface px-2"
                      />
                    </td>
                    <td className="border border-line p-2 align-top">
                      <select
                        aria-label={`${t('Mismatch line')} ${index + 1}`}
                        value={line.mismatch_reason}
                        onChange={(event) =>
                          updateLine(index, { mismatch_reason: event.target.value })
                        }
                        className="min-h-11 min-w-36 rounded-control border border-line bg-surface px-2"
                      >
                        <option value="">{t('None')}</option>
                        {mismatchReasons.map((item) => (
                          <option key={item.value} value={item.value}>
                            {t(item.label)}
                          </option>
                        ))}
                      </select>
                    </td>
                    <td className="border border-line p-2 align-top">
                      <Button
                        type="button"
                        busy={saving === line.key}
                        onClick={() => {
                          void saveLine(index);
                        }}
                      >
                        {t('Save line')}
                      </Button>
                      {line.problem && (
                        <p className="mt-2 text-sm text-danger" role="alert">
                          {line.problem}
                        </p>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Button
            type="button"
            look="secondary"
            onClick={() => {
              const last = lines.at(-1);
              const start =
                last && last.end_mileage !== '' ? Number(last.end_mileage) : filledStart;
              setLines((current) => [...current, newLine(start, today)]);
            }}
          >
            {t('Add line')}
          </Button>
        </>
      )}
    </div>
  );
}

function remainingHasTrips(trips: Trip[], vehicleId: string): boolean {
  return trips.some((trip) => trip.vehicle.id === vehicleId && !trip.cancelled);
}
