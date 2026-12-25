'use server';

import { cookies } from 'next/headers';
import { NAV_COOKIE, readUser, sessionCookie } from '@/lib/session';

export async function setNavCollapsedAction(collapsed: boolean): Promise<void> {
  if (!(await readUser())) return;
  (await cookies()).set(NAV_COOKIE, collapsed ? '1' : '0', {
    ...sessionCookie,
    maxAge: 60 * 60 * 24 * 365,
  });
}
