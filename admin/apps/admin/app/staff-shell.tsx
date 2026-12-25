import { cookies } from 'next/headers';
import type { ReactNode } from 'react';
import { StaffFrame } from './staff-frame';
import { menuGroupsFor } from '@/lib/menu';
import { NAV_COOKIE, type StaffUser } from '@/lib/session';

export async function StaffShell({ user, children }: { user: StaffUser; children: ReactNode }) {
  const collapsed = (await cookies()).get(NAV_COOKIE)?.value === '1';

  return (
    <StaffFrame
      user={{ id: user.id, name: user.name, email: user.email }}
      groups={menuGroupsFor(user.role)}
      startCollapsed={collapsed}
    >
      {children}
    </StaffFrame>
  );
}
