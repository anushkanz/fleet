import { expect, it } from 'vitest';
import { sessionCookie, TOKEN_COOKIE } from './session';

it('keeps the session token in an httpOnly cookie', () => {
  expect(TOKEN_COOKIE).toBe('fleet_token');
  expect(sessionCookie.httpOnly).toBe(true);
  expect(sessionCookie.sameSite).toBe('lax');
  expect(sessionCookie.path).toBe('/');
});
