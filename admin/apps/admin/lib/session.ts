import { cookies } from 'next/headers';
import { isStaffLanguage, type StaffLanguage } from './languages';
import { isStaffRole, type StaffRole } from './roles';

export const TOKEN_COOKIE = 'fleet_token';
export const USER_COOKIE = 'fleet_user';
export const CHALLENGE_COOKIE = 'fleet_challenge';
export const SETUP_COOKIE = 'fleet_setup';
export const NAV_COOKIE = 'fleet_nav_collapsed';

export type StaffUser = {
  id: number;
  name: string;
  email: string;
  role: StaffRole;
  language: StaffLanguage;
};

export const sessionCookie = {
  httpOnly: true,
  sameSite: 'lax' as const,
  secure: process.env.NODE_ENV === 'production',
  path: '/',
};

export async function readToken(): Promise<string | null> {
  return (await cookies()).get(TOKEN_COOKIE)?.value ?? null;
}

export async function readUser(): Promise<StaffUser | null> {
  const raw = (await cookies()).get(USER_COOKIE)?.value;
  if (!raw) return null;
  try {
    const parsed = JSON.parse(raw) as StaffUser;
    if (!parsed?.email || !isStaffRole(parsed.role)) return null;
    return {
      ...parsed,
      language: isStaffLanguage(parsed.language) ? parsed.language : 'en',
    };
  } catch {
    return null;
  }
}

export async function readChallenge(): Promise<string | null> {
  return (await cookies()).get(CHALLENGE_COOKIE)?.value ?? null;
}

export async function readSetup(): Promise<{
  token: string;
  secret: string;
  otpauthUrl: string;
} | null> {
  const raw = (await cookies()).get(SETUP_COOKIE)?.value;
  if (!raw) return null;
  try {
    const parsed = JSON.parse(raw) as { token: string; secret: string; otpauthUrl: string };
    if (!parsed.token || !parsed.secret) return null;
    return parsed;
  } catch {
    return null;
  }
}
