import type { Api } from '@fleet/api-client';
import type { VehicleDocument } from './documents';
import { driverNotes, vehicleNotes, type Driver } from './jobs';
import type { Vehicle } from './vehicles';

export async function loadAssignmentChoices(api: Api) {
  const [{ vehicles }, { drivers }] = await Promise.all([
    api<{ vehicles: Vehicle[] }>('GET', '/vehicles'),
    api<{ drivers: Driver[] }>('GET', '/drivers'),
  ]);

  const choices = await Promise.all(
    vehicles.map(async (vehicle) => {
      const { documents } = await api<{ documents: VehicleDocument[] }>(
        'GET',
        `/vehicles/${vehicle.id}/documents`,
      );
      const notes = vehicleNotes(vehicle, documents).filter((note) => note.startsWith('This '));
      return { id: vehicle.id, registration_number: vehicle.registration_number, notes };
    }),
  );

  return {
    vehicles: choices,
    drivers: drivers.map((driver) => ({ ...driver, notes: driverNotes(driver) })),
  };
}
