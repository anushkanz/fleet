export const staffRoles = [
  'super_admin',
  'administrator',
  'transport_manager',
  'clerk',
  'senior_manager',
] as const;

export type StaffRole = (typeof staffRoles)[number];

export function isStaffRole(value: string): value is StaffRole {
  return (staffRoles as readonly string[]).includes(value);
}

export function roleLabel(role: StaffRole): string {
  return {
    super_admin: 'Super admin',
    administrator: 'Administrator',
    transport_manager: 'Transport manager',
    clerk: 'Clerk',
    senior_manager: 'Senior manager',
  }[role];
}
