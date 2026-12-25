import { jobTouchesDay, type Job } from './jobs';
import type { Vehicle } from './vehicles';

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

export function todaysJobs(jobs: Job[], today: string): Job[] {
  return jobs.filter((job) => !job.cancelled && jobTouchesDay(job, today));
}

export function vehiclesUnderRepair(vehicles: Vehicle[]): Vehicle[] {
  return vehicles.filter((vehicle) => !vehicle.cancelled && vehicle.status === 'under_repair');
}

export function startPath(role: string): string {
  return role === 'senior_manager' ? '/reports' : '/';
}
