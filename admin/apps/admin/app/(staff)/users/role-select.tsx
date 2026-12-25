'use client';

import { useT } from '@/app/i18n-provider';
import { roleLabel, type StaffRole } from '@/lib/roles';

export function RoleSelect({
  name = 'role',
  roles,
  defaultValue,
}: {
  name?: string;
  roles: StaffRole[];
  defaultValue?: StaffRole;
}) {
  const t = useT();
  return (
    <div className="grid gap-1">
      <label htmlFor={name} className="font-medium">
        {t('Role')}
      </label>
      <select
        id={name}
        name={name}
        defaultValue={defaultValue ?? roles[0]}
        required
        className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
      >
        {roles.map((role) => (
          <option key={role} value={role}>
            {t(roleLabel(role))}
          </option>
        ))}
      </select>
    </div>
  );
}
