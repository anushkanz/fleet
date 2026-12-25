export const vehicleStatuses = [
  { value: 'available', label: 'Available' },
  { value: 'in_use', label: 'In use' },
  { value: 'under_repair', label: 'Under repair' },
  { value: 'disposed', label: 'Disposed' },
] as const;

export type VehicleStatus = (typeof vehicleStatuses)[number]['value'];

export type VehicleListRef = {
  id: string;
  name: string;
};

export type Vehicle = {
  id: string;
  registration_number: string;
  vehicle_type: VehicleListRef;
  vehicle_group: VehicleListRef;
  fuel_type: VehicleListRef;
  ownership: string;
  status: VehicleStatus;
  tank_size: number;
  current_mileage: number;
  cancelled: boolean;
  cancellation_reason: string | null;
  service_status?: 'ok' | 'warning' | 'due' | 'overdue';
  service_blocked?: boolean;
};

export type VehicleFilters = {
  q?: string;
  status?: string;
  type?: string;
  group?: string;
};

export function statusLabel(status: string): string {
  return vehicleStatuses.find((item) => item.value === status)?.label ?? status;
}

export function isVehicleStatus(value: string): value is VehicleStatus {
  return vehicleStatuses.some((item) => item.value === value);
}

export function filterVehicles(vehicles: Vehicle[], filters: VehicleFilters): Vehicle[] {
  const needle = (filters.q ?? '').trim().toLowerCase();

  return vehicles.filter((vehicle) => {
    if (filters.status && vehicle.status !== filters.status) return false;
    if (filters.type && vehicle.vehicle_type.id !== filters.type) return false;
    if (filters.group && vehicle.vehicle_group.id !== filters.group) return false;
    if (needle === '') return true;

    const haystack = [
      vehicle.registration_number,
      vehicle.vehicle_type.name,
      vehicle.vehicle_group.name,
      vehicle.fuel_type.name,
      vehicle.ownership,
      statusLabel(vehicle.status),
    ]
      .join(' ')
      .toLowerCase();

    return haystack.includes(needle);
  });
}
