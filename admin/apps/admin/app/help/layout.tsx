import type { ReactNode } from 'react';
import { StaffShell } from '../staff-shell';
import { readUser } from '@/lib/session';

export default async function HelpLayout({ children }: { children: ReactNode }) {
  const user = await readUser();
  if (!user) return <div className="min-h-dvh p-6">{children}</div>;

  return <StaffShell user={user}>{children}</StaffShell>;
}
