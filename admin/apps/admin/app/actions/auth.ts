'use server';

import { ApiError } from '@fleet/api-client';
import { cookies } from 'next/headers';
import { redirect } from 'next/navigation';
import { guestApi, staffApi } from '@/lib/api';
import { startPath } from '@/lib/home';
import { isStaffLanguage } from '@/lib/languages';
import { isStaffRole } from '@/lib/roles';
import {
  CHALLENGE_COOKIE,
  SETUP_COOKIE,
  TOKEN_COOKIE,
  USER_COOKIE,
  sessionCookie,
} from '@/lib/session';

type SignInAnswer = {
  status: string;
  token?: string;
  challenge_token?: string;
  setup_token?: string;
  secret?: string;
  otpauth_url?: string;
  user?: { id: number; name: string; email: string; language?: string; roles: string[] };
};

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

async function startSession(answer: SignInAnswer) {
  const role = answer.user?.roles[0];
  if (!answer.token || !answer.user || !role || !isStaffRole(role)) {
    throw new Error('The sign-in answer was incomplete.');
  }
  const jar = await cookies();
  jar.set(TOKEN_COOKIE, answer.token, sessionCookie);
  jar.set(
    USER_COOKIE,
    JSON.stringify({
      id: answer.user.id,
      name: answer.user.name,
      email: answer.user.email,
      role,
      language: isStaffLanguage(answer.user.language ?? '') ? answer.user.language : 'en',
    }),
    sessionCookie,
  );
  jar.delete(CHALLENGE_COOKIE);
  jar.delete(SETUP_COOKIE);
}

export async function signInAction(_prev: string | null, form: FormData): Promise<string | null> {
  const email = String(form.get('email') ?? '');
  const password = String(form.get('password') ?? '');
  try {
    const api = await guestApi();
    const answer = await api<SignInAnswer>('POST', '/sign-in', { email, password });
    const jar = await cookies();
    if (answer.status === 'authenticated') {
      await startSession(answer);
      redirect(startPath(answer.user?.roles[0] ?? ''));
    }
    if (answer.status === 'two_factor_required' && answer.challenge_token) {
      jar.set(CHALLENGE_COOKIE, answer.challenge_token, { ...sessionCookie, maxAge: 300 });
      jar.delete(SETUP_COOKIE);
      redirect('/two-step');
    }
    if (
      answer.status === 'two_factor_setup_required' &&
      answer.setup_token &&
      answer.secret &&
      answer.otpauth_url
    ) {
      jar.set(
        SETUP_COOKIE,
        JSON.stringify({
          token: answer.setup_token,
          secret: answer.secret,
          otpauthUrl: answer.otpauth_url,
        }),
        { ...sessionCookie, maxAge: 300 },
      );
      jar.delete(CHALLENGE_COOKIE);
      redirect('/two-step');
    }
    return 'Sign-in could not be finished.';
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function twoStepAction(_prev: string | null, form: FormData): Promise<string | null> {
  const code = String(form.get('code') ?? '');
  const jar = await cookies();
  const challenge = jar.get(CHALLENGE_COOKIE)?.value;
  const setupRaw = jar.get(SETUP_COOKIE)?.value;
  try {
    const api = await guestApi();
    let answer: SignInAnswer;
    if (setupRaw) {
      const setup = JSON.parse(setupRaw) as { token: string };
      answer = await api<SignInAnswer>('POST', '/two-step/setup', {
        setup_token: setup.token,
        code,
      });
    } else if (challenge) {
      answer = await api<SignInAnswer>('POST', '/two-step', { challenge_token: challenge, code });
    } else {
      return 'Start sign-in again.';
    }
    await startSession(answer);
    redirect(startPath(answer.user?.roles[0] ?? ''));
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function forgotPasswordAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await guestApi();
    await api('POST', '/forgot-password', { email: String(form.get('email') ?? '') });
    return 'sent';
  } catch (error) {
    return messageFrom(error);
  }
}

export async function setPasswordAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  try {
    const api = await guestApi();
    await api('POST', '/set-password', {
      email: String(form.get('email') ?? ''),
      token: String(form.get('token') ?? ''),
      password: String(form.get('password') ?? ''),
      password_confirmation: String(form.get('password_confirmation') ?? ''),
    });
    redirect('/sign-in');
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }
}

export async function signOutAction(): Promise<void> {
  try {
    const api = await staffApi();
    await api('POST', '/sign-out');
  } catch {
    // The cookie is cleared even if the API token has already ended.
  }
  const jar = await cookies();
  jar.delete(TOKEN_COOKIE);
  jar.delete(USER_COOKIE);
  jar.delete(CHALLENGE_COOKIE);
  jar.delete(SETUP_COOKIE);
  redirect('/sign-in');
}
