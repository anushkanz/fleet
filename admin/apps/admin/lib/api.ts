import { createApi } from '@fleet/api-client';
import { headers } from 'next/headers';
import { readToken } from './session';

export async function staffApi() {
  const token = await readToken();
  const incoming = await headers();
  return createApi({
    baseUrl: process.env.API_BASE_URL ?? 'http://127.0.0.1:8100',
    token: token ?? undefined,
    clientIp: incoming.get('x-forwarded-for') ?? incoming.get('x-real-ip') ?? undefined,
  });
}

export async function guestApi() {
  const incoming = await headers();
  return createApi({
    baseUrl: process.env.API_BASE_URL ?? 'http://127.0.0.1:8100',
    clientIp: incoming.get('x-forwarded-for') ?? incoming.get('x-real-ip') ?? undefined,
  });
}
