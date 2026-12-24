import { staffRoles, type StaffRole } from './roles';

export type ManagedUser = {
  id: string;
  name: string;
  email: string;
  role: StaffRole;
  deactivated: boolean;
  two_factor_enabled: boolean;
  invitation_pending: boolean;
};

/** Presentation of the rule that only a super admin manages administrators. The API still checks. */
export function canManageTarget(actor: StaffRole, target: StaffRole): boolean {
  if (actor === 'super_admin') return true;
  if (actor === 'administrator') {
    return target !== 'super_admin' && target !== 'administrator';
  }
  return false;
}

export function assignableRoles(actor: StaffRole): StaffRole[] {
  return staffRoles.filter((role) => canManageTarget(actor, role));
}
