import { Field } from '@fleet/ui';
import type { ListItem } from '@/lib/lists';
import { vehicleStatuses, type Vehicle } from '@/lib/vehicles';

function Select({
  label,
  name,
  options,
  defaultValue,
}: {
  label: string;
  name: string;
  options: { value: string; label: string }[];
  defaultValue?: string;
}) {
  return (
    <div className="grid gap-1">
      <label htmlFor={name} className="font-medium">
        {label}
      </label>
      <select
        id={name}
        name={name}
        defaultValue={defaultValue ?? options[0]?.value}
        required
        className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
      >
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </div>
  );
}

function activeOrCurrent(items: ListItem[], currentId?: string): ListItem[] {
  return items.filter((item) => item.active || item.id === currentId);
}

export function VehicleFields({
  vehicle,
  types,
  groups,
  fuels,
}: {
  vehicle?: Vehicle;
  types: ListItem[];
  groups: ListItem[];
  fuels: ListItem[];
}) {
  return (
    <>
      <Field
        label="Registration number"
        name="registration_number"
        defaultValue={vehicle?.registration_number}
        autoComplete="off"
        required
      />
      <Select
        label="Type"
        name="vehicle_type"
        defaultValue={vehicle?.vehicle_type.id}
        options={activeOrCurrent(types, vehicle?.vehicle_type.id).map((item) => ({
          value: item.id,
          label: item.name,
        }))}
      />
      <Select
        label="Group"
        name="vehicle_group"
        defaultValue={vehicle?.vehicle_group.id}
        options={activeOrCurrent(groups, vehicle?.vehicle_group.id).map((item) => ({
          value: item.id,
          label: item.name,
        }))}
      />
      <Select
        label="Fuel type"
        name="fuel_type"
        defaultValue={vehicle?.fuel_type.id}
        options={activeOrCurrent(fuels, vehicle?.fuel_type.id).map((item) => ({
          value: item.id,
          label: item.name,
        }))}
      />
      <Field label="Ownership" name="ownership" defaultValue={vehicle?.ownership} required />
      <Select
        label="Status"
        name="status"
        defaultValue={vehicle?.status ?? 'available'}
        options={vehicleStatuses.map((item) => ({ value: item.value, label: item.label }))}
      />
      <Field
        label="Tank size"
        name="tank_size"
        type="number"
        min={1}
        step={1}
        defaultValue={vehicle?.tank_size}
        hint="Whole litres."
        required
      />
      <Field
        label="Current mileage"
        name="current_mileage"
        type="number"
        min={0}
        step={1}
        defaultValue={vehicle?.current_mileage}
        hint="Whole km."
        required
      />
    </>
  );
}
