import { jobTouchesDay, type Job } from './jobs';
import { vehicleStatuses, type Vehicle, type VehicleStatus } from './vehicles';

export type ReminderDocument = {
  vehicle: string;
  type: string;
  expires_on: string;
  days: number;
};

export type ReminderLicence = {
  driver: string;
  expires_on: string;
  days: number;
};

export type ReminderService = {
  vehicle: string;
  plan: string;
  due_on: string;
  due_mileage: number;
  status: string;
};

export type ReminderPart = {
  vehicle: string;
  kind: string;
  position: string;
  end_on: string;
  end_mileage: number;
  status: string;
};

export type Reminders = {
  documents: ReminderDocument[];
  licences: ReminderLicence[];
  services: ReminderService[];
  parts: ReminderPart[];
};

export type VehicleStatusCounts = Record<VehicleStatus, number>;

export type VehicleBoardRow = {
  id: string;
  registration_number: string;
  group: string;
  status: VehicleStatus;
  current_mileage: number;
  service_status: NonNullable<Vehicle['service_status']>;
  service_blocked: boolean;
};

export function todaysJobs(jobs: Job[], today: string): Job[] {
  return jobs.filter((job) => !job.cancelled && jobTouchesDay(job, today));
}

export function vehiclesUnderRepair(vehicles: Vehicle[]): Vehicle[] {
  return vehicles.filter((vehicle) => !vehicle.cancelled && vehicle.status === 'under_repair');
}

export function activeVehicles(vehicles: Vehicle[]): Vehicle[] {
  return vehicles.filter((vehicle) => !vehicle.cancelled);
}

export function statusCounts(vehicles: Vehicle[]): VehicleStatusCounts {
  const counts = Object.fromEntries(
    vehicleStatuses.map((item) => [item.value, 0]),
  ) as VehicleStatusCounts;

  for (const vehicle of activeVehicles(vehicles)) {
    counts[vehicle.status] += 1;
  }

  return counts;
}

export function vehicleBoardRows(vehicles: Vehicle[]): VehicleBoardRow[] {
  return activeVehicles(vehicles).map((vehicle) => ({
    id: vehicle.id,
    registration_number: vehicle.registration_number,
    group: vehicle.vehicle_group.name,
    status: vehicle.status,
    current_mileage: vehicle.current_mileage,
    service_status: vehicle.service_status ?? 'ok',
    service_blocked: vehicle.service_blocked ?? false,
  }));
}

export function startPath(role: string): string {
  return role === 'senior_manager' ? '/reports' : '/';
}
