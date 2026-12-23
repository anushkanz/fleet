import { redirect } from 'next/navigation';
import type { ReactNode } from 'react';
import { StaffShell } from '../staff-shell';
import { readUser } from '@/lib/session';

export default async function StaffLayout({ children }: { children: ReactNode }) {
  const user = await readUser();
  if (!user) redirect('/sign-in');

  return <StaffShell user={user}>{children}</StaffShell>;
}
